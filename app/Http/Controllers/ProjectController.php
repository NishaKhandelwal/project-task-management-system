<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Http\Requests\StoreProjectRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->user()->projects()
            ->withCount('tasks');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $projects = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return view('projects.index', compact('projects'));
    }

    public function create(): View
    {
        return view('projects.create');
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $request->user()->projects()->create($request->validated());

        return redirect()->route('projects.index')
            ->with('success', 'Project created successfully!');
    }

    public function show(Request $request, Project $project): View
    {
        $project = $request->user()->projects()
            ->findOrFail($project->id);

        $project->load('tasks');

        return view('projects.show', compact('project'));
    }

    public function edit(Request $request, Project $project): View
    {
        $project = $request->user()->projects()
            ->findOrFail($project->id);

        return view('projects.edit', compact('project'));
    }

    public function update(
        StoreProjectRequest $request,
        Project $project
    ): RedirectResponse {
        $project = $request->user()->projects()
            ->findOrFail($project->id);

        $project->update($request->validated());

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project updated successfully!');
    }

    public function destroy(
        Request $request,
        Project $project
    ): RedirectResponse {
        $project = $request->user()->projects()
            ->findOrFail($project->id);

        if ($project->tasks()->exists()) {
            return redirect()->route('projects.index')
                ->with('error', 'Cannot delete a project that has tasks. Delete or move its tasks first.');
        }

        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Project deleted successfully!');
    }
}
