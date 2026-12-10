<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Project;
use App\Http\Requests\StoreTaskRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class taskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Retrieve tasks only from projects owned by the logged-in user.
        $query = Task::whereHas('project', function ($projectQuery) use ($user) {
            $projectQuery->where('user_id', $user->id);
        })->with('project');

        // Search tasks by title.
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        // Filter tasks by status.
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter tasks by project.
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $tasks = $query->latest()
            ->paginate(10)
            ->withQueryString();

        // Show only the logged-in user's projects in the filter dropdown.
        $projects = $user->projects()
            ->orderBy('name')
            ->get();

        return view('tasks.index', compact('tasks', 'projects'));
    }

    public function create(Request $request): View
    {
        $projects = $request->user()->projects()
            ->orderBy('name')
            ->get();

        $selectedProjectId = request()->query('project_id');

        return view('tasks.create', compact(
            'projects',
            'selectedProjectId'
        ));
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Find the selected project within the user's own projects.
        $project = $request->user()->projects()
            ->findOrFail($validated['project_id']);

        unset($validated['project_id']);

        // Create the task through its owning project.
        $project->tasks()->create($validated);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Task created successfully!');
    }

    public function edit(Request $request, Task $task): View
    {
        $task = $this->findOwnedTask($request, $task);

        $projects = $request->user()->projects()
            ->orderBy('name')
            ->get();

        return view('tasks.edit', compact('task', 'projects'));
    }

    public function update(
        StoreTaskRequest $request,
        Task $task
    ): RedirectResponse {
        $task = $this->findOwnedTask($request, $task);

        $validated = $request->validated();

        $task->update($validated);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Task updated successfully!');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $task = $this->findOwnedTask($request, $task);

        $task->delete();

        return redirect()->route('tasks.index')
            ->with('success', 'Task deleted successfully.');
    }

    public function show(Request $request, Task $task): View
    {
        $task = $this->findOwnedTask($request, $task);

        $task->load('project');

        return view('tasks.show', compact('task'));
    }

    /**
     * Retrieve a task only if its project belongs to the current user.
     */
    private function findOwnedTask(Request $request, Task $task): Task
    {
        return Task::whereHas('project', function ($projectQuery) use ($request) {
            $projectQuery->where('user_id', $request->user()->id);
        })->findOrFail($task->id);
    }
}
