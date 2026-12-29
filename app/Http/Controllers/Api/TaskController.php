<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    use AuthorizesRequests;

    // Get tasks belonging to the authenticated user's projects.
    
    // Get tasks belonging to the user's projects or assigned to them.
    public function index(Request $request)
    {
        $this->authorize('viewAny', Task::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => [
                'nullable',
                Rule::in(['Pending', 'In Progress', 'Completed']),
            ],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where(function ($q) use ($request) {
                    $me = $request->user();
                    if ($me->role !== 'admin') {
                        $q->where(fn ($w) => $w->where('user_id', $me->id)
                            ->orWhereIn('id', Task::where('assignee_id', $me->id)->select('project_id')));
                    }
                }),
            ],
        ]);

        $user = $request->user();

        $query = Task::query()
            ->with(['project', 'assignee']);

        // Admins can see all tasks.
        // Other users can see tasks in their projects or tasks assigned to them.
        if ($user->role !== 'admin') {
            $query->where(function ($query) use ($user) {
                $query->whereHas('project', function ($projectQuery) use ($user) {
                    $projectQuery->where('user_id', $user->id);
                })->orWhere('assignee_id', $user->id);
            });
        }

        if (! empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['project_id'])) {
            $query->where('project_id', $validated['project_id']);
        }

        $tasks = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'tasks' => $tasks,
            'filter_projects' => Project::query()
                ->when($user->role !== 'admin', fn ($q) => $q->where(fn ($w) => $w->where('user_id', $user->id)
                    ->orWhereHas('tasks', fn ($t) => $t->where('assignee_id', $user->id))))
                ->orderBy('name')
                ->get(['id', 'name']),
        ], 200);
    }
    // Create a task.
    // Return assignments the user has not been told about, and mark them as seen.
    public function newAssignments(Request $request)
    {
        $tasks = Task::where('assignee_id', $request->user()->id)
            ->whereNull('assignment_seen_at')
            ->get(['id', 'title']);

        // toBase() leaves updated_at unchanged.
        Task::whereKey($tasks->modelKeys())->toBase()->update(['assignment_seen_at' => now()]);

        return response()->json(['tasks' => $tasks]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $projectRule = Rule::exists('projects', 'id');

        // Regular users can only select their own projects.
        // Admins can select any existing project.
        if ($user->role !== 'admin') {
            $projectRule->where('user_id', $user->id);
        }

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => [
                'required',
                Rule::in(['Pending', 'In Progress', 'Completed']),
            ],
            'due_date' => ['nullable', 'date'],
            'project_id' => [
                'required',
                'integer',
                $projectRule,
            ],
        ];

        $rules['assignee_id'] = ['nullable', 'integer', Rule::exists('users', 'id')];

        $validated = $request->validate($rules);

        // Find the selected project, including projects owned by other users.
        $project = Project::findOrFail($validated['project_id']);

        // The TaskPolicy decides whether this user can create a task here.
        $this->authorize('create', [Task::class, $project]);

                unset($validated['project_id']);

        $task = $project->tasks()->create($validated);

        return response()->json([
            'message' => 'Task created successfully.',
            'task' => $task->load(['project', 'assignee']),
            'task_id' => $task->id,
        ], 201);
    }

    // Get a specific task.
    public function show(Request $request, string $id)
    {
        $task = Task::with(['project', 'assignee', 'attachments'])->findOrFail($id);
        $this->authorize('view', $task);

        return response()->json([
            'task' => $task,
        ], 200);
    }

    // Update a task.
    public function update(Request $request, string $id)
    {
        $task = Task::with('project')->findOrFail($id);

        $user = $request->user();

        // Assignees may change the status and nothing else.
        if ($user->cannot('update', $task)) {
            $this->authorize('updateStatus', $task);
            abort_if($request->except('status') !== [], 403, 'You can only change the task status.');

            $task->update($request->validate([
                'status' => ['required', Rule::in(['Pending', 'In Progress', 'Completed'])],
            ]));

            return response()->json([
                'message' => 'Task updated successfully.',
                'task' => $task->load(['project', 'assignee']),
            ], 200);
        }

        $rules = [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => [
                'sometimes',
                'required',
                Rule::in(['Pending', 'In Progress', 'Completed']),
            ],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'project_id' => [
                'sometimes',
                'required',
                'integer',
                $user->role === 'admin'
                    ? Rule::exists('projects', 'id')
                    : Rule::exists('projects', 'id')->where('user_id', $user->id),
            ],
            'assignee_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')],
        ];

                $validated = $request->validate($rules);

        if (isset($validated['project_id'])) {
            $project = Project::findOrFail($validated['project_id']);

            $task->project()->associate($project);

            unset($validated['project_id']);
        }

        $task->update($validated);

        return response()->json([
            'message' => 'Task updated successfully.',
            'task' => $task->load(['project', 'assignee']),
        ], 200);
    }

    // Delete a task.
    public function destroy(Request $request, string $id)
    {
        $task = Task::with('project')->findOrFail($id);

        $this->authorize('delete', $task);

        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully.',
        ], 200);
    }
}
