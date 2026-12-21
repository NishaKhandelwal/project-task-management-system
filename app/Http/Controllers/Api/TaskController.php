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

    // Get tasks belonging to the authenticated user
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

        $query = Task::whereHas('project', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with('project');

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

    // Create a task
    public function store(Request $request)
    {
        $validated = $request->validate([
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
                Rule::exists('projects', 'id')
                    ->where('user_id', $request->user()->id),
            ],
        ]);

        $project = $request->user()
            ->projects()
            ->findOrFail($validated['project_id']);

        $this->authorize('create', [Task::class, $project]);

        unset($validated['project_id']);

        $task = $project->tasks()->create($validated);

        return response()->json([
            'message' => 'Task created successfully.',
            'task' => $task->load('project'),
        ], 201);
    }

    // Get a specific task
    public function show(Request $request, string $id)
    {
        $task = Task::with('project')->findOrFail($id);

        $this->authorize('view', $task);

        return response()->json([
            'task' => $task,
        ], 200);
    }

    // Update a task
    public function update(Request $request, string $id)
    {
        $task = Task::with('project')->findOrFail($id);

        $this->authorize('update', $task);

        $validated = $request->validate([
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
                    ->where('user_id', $request->user()->id),
            ],
        ]);

        if (isset($validated['project_id'])) {
            $project = $request->user()
                ->projects()
                ->findOrFail($validated['project_id']);

            $task->project()->associate($project);

            unset($validated['project_id']);
        }

        $task->update($validated);

        return response()->json([
            'message' => 'Task updated successfully.',
            'task' => $task->load('project'),
        ], 200);
    }

    // Delete a task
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
