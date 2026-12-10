<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    // Get tasks belonging to the authenticated user
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in([
                'Pending',
                'In Progress',
                'Completed',
            ])],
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

        // Search by task title or description
        if (! empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // Filter by project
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
        $task = $this->findOwnedTask($request, $id);

        return response()->json([
            'task' => $task,
        ], 200);
    }

    // Update a task
    public function update(Request $request, string $id)
    {
        $task = $this->findOwnedTask($request, $id);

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

        // Change the task's project if project_id is supplied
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
        $task = $this->findOwnedTask($request, $id);

        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully.',
        ], 200);
    }

    // Find a task only if it belongs to the authenticated user
    private function findOwnedTask(Request $request, string $id): Task
    {
        $user = $request->user();

        return Task::whereHas('project', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->with('project')
            ->findOrFail($id);
    }
}
