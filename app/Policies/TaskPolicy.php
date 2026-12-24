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
            $task->project?->isManagedBy($user) ||
            $user->id === $task->assignee_id
        )
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user, Project $project): Response
    {
        return (
            $project?->isManagedBy($user)
        )
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function updateStatus(User $user, Task $task): Response
    {
        return ($task->project?->isManagedBy($user) || $user->id === $task->assignee_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Task $task): Response
    {
        return $task->project?->isManagedBy($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Task $task): Response
    {
        return $task->project?->isManagedBy($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
