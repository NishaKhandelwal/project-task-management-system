<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
class ProjectController extends Controller
{
    use AuthorizesRequests;
    // Get all projects belonging to the authenticated user
    public function index(Request $request)
    {
        $this->authorize('viewAny', Project::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $query = Project::query()
            ->with(['user:id,name'])
            ->withCount('tasks');

        // Normal users can see only their own projects.
        // Admins can see projects belonging to everyone.
        if ($request->user()->role !== 'admin') {
            $query->where('user_id', $request->user()->id);
        }

        if (! empty($validated['search'])) {
            $search = $validated['search'];

            $query->where('name', 'like', "%{$search}%");
        }

        $projects = $query->latest()
            ->paginate(min($request->integer('per_page', 10), 100))
            ->withQueryString();

        return response()->json([
            'projects' => $projects,
        ], 200);
    }
    // Create a new project
    
    public function store(Request $request)
    {
        $this->authorize('create', Project::class);

        $isAdmin = $request->user()->role === 'admin';

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];

        // Only administrators can select a project owner.
        if ($isAdmin) {
            $rules['user_id'] = ['sometimes', 'required', 'integer', 'exists:users,id'];
        }

        $validated = $request->validate($rules);

        if (isset($validated['user_id'])) {
            $owner = \App\Models\User::findOrFail($validated['user_id']);
        } else {
            $owner = $request->user();
        }

        unset($validated['user_id']);

        $project = $owner->projects()->create($validated);

        return response()->json([
            'message' => 'Project created successfully.',
            'project' => $project->load('user:id,name'),
        ], 201);
    }

    // Get a specific project with its tasks
    public function show(Request $request, string $id)
    {
        $project = Project::findOrFail($id);
        $this->authorize('view', $project);

        $user = $request->user();
        $manages = $project?->isManagedBy($user);
        // Assignees receive only their own tasks.
        $own = fn ($q) => $manages ? $q : $q->where('assignee_id', $user->id);

        $project->load(['user:id,name', 'tasks' => $own, 'tasks.assignee:id,name'])
            ->loadCount(['tasks' => $own]);

        return response()->json(['project' => $project], 200);
    }

    // Update a project
    public function update(Request $request, string $id)
    {
        $project = Project::findOrFail($id);

        $this->authorize('update', $project);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        if ($request->user()->role === 'admin') {
            $owner = $request->validate(['user_id' => ['sometimes', 'required', 'integer', 'exists:users,id']]);
            $project->user_id = $owner['user_id'] ?? $project->user_id;
        }

        $project->update($validated);

        return response()->json([
            'message' => 'Project updated successfully.',
            'project' => $project,
        ], 200);
    }

    // Delete a project only if it has no tasks
    public function destroy(Request $request, string $id)
    {
        $project = Project::findOrFail($id);

        $this->authorize('delete', $project);

        if ($project->tasks()->exists()) {
            return response()->json([
                'message' => 'This project has tasks and cannot be deleted. Delete its tasks or move them to another project first.',
            ], 422);
        }

        $project->delete();

        return response()->json([
            'message' => 'Project deleted successfully.',
        ], 200);
    }
}
