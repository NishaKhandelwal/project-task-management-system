<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

// Viewing and posting use the task/project "view" policy.
class CommentPolicy
{
    public function update(User $user, Comment $comment): Response
    {
        return $this->ownsAccessibleComment($user, $comment);
    }

    public function delete(User $user, Comment $comment): Response
    {
        return $this->ownsAccessibleComment($user, $comment);
    }

    private function ownsAccessibleComment(User $user, Comment $comment): Response
    {
        // Hide the comment from anyone who can no longer see its task/project.
        if (! Gate::forUser($user)->allows('view', $comment->commentable)) {
            return Response::denyAsNotFound();
        }

        return $user->id === $comment->user_id
            ? Response::allow()
            : Response::deny();
    }
}
