<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): Response
    {
        return $this->participates($user, $project);
    }

    public function discuss(User $user, Project $project): Response
    {
        return $this->participates($user, $project);
    }

    // Admin, owner, or anyone with a task currently assigned in the project.
    private function participates(User $user, Project $project): Response
    {
        return ($user->role === 'admin' || $user->id === $project->user_id
                || $project->tasks()->where('assignee_id', $user->id)->exists())
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Project $project): Response
    {
        return $user->id === $project->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Project $project): Response
    {
        return $user->id === $project->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
