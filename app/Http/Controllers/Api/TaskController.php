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
                Rule::exists('projects', 'id')
                    ->where('user_id', $request->user()->id),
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
        ], 200);
    }
    // Create a task.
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

        // Only admins can choose a task assignee.
        if ($user->role === 'admin') {
            $rules['assignee_id'] = [
                'nullable',
                'integer',
                Rule::exists('users', 'id'),
            ];
        }

        $validated = $request->validate($rules);

        // Find the selected project, including projects owned by other users.
        $project = Project::findOrFail($validated['project_id']);

        // The TaskPolicy decides whether this user can create a task here.
        $this->authorize('create', [Task::class, $project]);

        // Default the assignee to the logged-in user if none was selected.
        $validated['assignee_id'] = $validated['assignee_id'] ?? $user->id;

        unset($validated['project_id']);

        $task = $project->tasks()->create($validated);

        return response()->json([
            'message' => 'Task created successfully.',
            'task' => $task->load(['project', 'assignee']),
        ], 201);
    }

    // Get a specific task.
    public function show(Request $request, string $id)
    {
        $task = Task::with(['project', 'assignee'])->findOrFail($id);

        $this->authorize('view', $task);

        return response()->json([
            'task' => $task,
        ], 200);
    }

    // Update a task.
    public function update(Request $request, string $id)
    {
        $task = Task::with('project')->findOrFail($id);

        $this->authorize('update', $task);

        $user = $request->user();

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
                Rule::exists('projects', 'id')
                    ->where('user_id', $user->id),
            ],
        ];

        // Only admins can change the assignee.
        if ($user->role === 'admin') {
            $rules['assignee_id'] = [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id'),
            ];
        } elseif ($request->exists('assignee_id')) {
            abort(403, 'You are not allowed to change the task assignee.');
        }

        $validated = $request->validate($rules);

        if (isset($validated['project_id'])) {
            $project = $user->projects()
                ->findOrFail($validated['project_id']);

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
