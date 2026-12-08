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
        $query = Task::with('project');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $tasks = $query->latest()
            ->paginate(10)
            ->withQueryString();

        $projects = Project::orderBy('name')->get();

        return view('tasks.index', compact('tasks', 'projects'));
    }  
    public function create(): View
    {
        $projects = Project::orderBy('name')->get();

        $selectedProjectId = request()->query('project_id');

        return view('tasks.create', compact(
            'projects',
            'selectedProjectId'
        ));
    }
    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $project = Project::findOrFail($validated['project_id']);

        unset($validated['project_id']);

        $project->tasks()->create($validated);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Task created successfully!');
    }
    public function edit(Task $task)
    {
        $projects = Project::orderBy('name')->get();

        return view('tasks.edit', compact('task', 'projects'));
    }
    public function update(StoreTaskRequest $request,Task $task): RedirectResponse {
        $validated = $request->validated();

        $task->update($validated);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Task updated successfully!');
    }
    public function destroy(Task $task)
    {
        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Task deleted successfully.');
    }
    public function show(Task $task): View
    {
        $task->load('project');

        return view('tasks.show', compact('task'));
    }

}
