<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): Response
    {
        return (
            $user->role === 'admin' ||
            $user->id === $task->project->user_id ||
            $user->id === $task->assignee_id
        )
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user, Project $project): Response
    {
        return (
            $user->role === 'admin' ||
            $user->id === $project->user_id
        )
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function updateStatus(User $user, Task $task): Response
    {
        return ($user->role === 'admin' || $user->id === $task->project->user_id || $user->id === $task->assignee_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Task $task): Response
    {
        return $user->role === 'admin' || $user->id === $task->project->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Task $task): Response
    {
        return $user->role === 'admin' || $user->id === $task->project->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
