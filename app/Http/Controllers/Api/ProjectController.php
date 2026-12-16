<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    // Get all projects belonging to the authenticated user
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $query = $request->user()
            ->projects()
            ->withCount('tasks');

        // Search projects by name
        if (! empty($validated['search'])) {
            $search = $validated['search'];

            $query->where('name', 'like', "%{$search}%");
        }

        $projects = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'projects' => $projects,
        ], 200);
    }

    // Create a new project
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $project = $request->user()
            ->projects()
            ->create($validated);

        return response()->json([
            'message' => 'Project created successfully.',
            'project' => $project,
        ], 201);
    }

    // Get a specific project with its tasks
    public function show(Request $request, string $id)
    {
        $project = $request->user()
            ->projects()
            ->with('tasks')
            ->withCount('tasks')
            ->findOrFail($id);

        return response()->json([
            'project' => $project,
        ], 200);
    }

    // Update a project
    public function update(Request $request, string $id)
    {
        $project = $request->user()
            ->projects()
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $project->update($validated);

        return response()->json([
            'message' => 'Project updated successfully.',
            'project' => $project,
        ], 200);
    }

    // Delete a project only if it has no tasks
    public function destroy(Request $request, string $id)
    {
        $project = $request->user()
            ->projects()
            ->findOrFail($id);

        if ($project->tasks()->exists()) {
            return response()->json([
                'message' => 'This project has tasks and cannot be deleted. Please reassign or complete its tasks first.',
            ], 422);
        }

        $project->delete();

        return response()->json([
            'message' => 'Project deleted successfully.',
        ], 200);
    }
}
