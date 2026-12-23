<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, string $id)
    {
        $resource = $this->resource($id);
        $userId = $request->user()->id;

        $comments = $resource->comments()
            ->withTrashed()
            ->whereNull('parent_id')
            // Keep a deleted comment only if it still has replies.
            ->where(fn ($q) => $q->whereNull('deleted_at')->orWhereHas('replies'))
            ->with(['user:id,name', 'replies.user:id,name'])
            ->oldest()
            ->orderBy('id')
            ->get()
            ->map(fn (Comment $c) => $this->present($c, $userId) + [
                'replies' => $c->replies->map(fn ($r) => $this->present($r, $userId)),
            ]);

        return response()->json(['comments' => $comments]);
    }

    public function store(Request $request, string $id)
    {
        $resource = $this->resource($id);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $parentId = $data['parent_id'] ?? null;

        // A reply must target a top-level comment on this same task or project.
        if ($parentId && ! $resource->comments()->whereNull('parent_id')->whereKey($parentId)->exists()) {
            throw ValidationException::withMessages([
                'body' => 'You cannot reply to this comment.',
            ]);
        }

        $comment = new Comment(['body' => $data['body']]);
        $comment->user_id = $request->user()->id;
        $comment->parent_id = $parentId;
        $resource->comments()->save($comment);

        return response()->json(['message' => 'Comment posted.'], 201);
    }

    public function update(Request $request, string $id, string $comment)
    {
        $comment = $this->resource($id)->comments()->findOrFail($comment);
        $this->authorize('update', $comment);

        $comment->update($request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]));

        return response()->json(['message' => 'Comment updated.']);
    }

    public function destroy(string $id, string $comment)
    {
        $comment = $this->resource($id)->comments()->findOrFail($comment);
        $this->authorize('delete', $comment);
        $comment->delete();

        return response()->json(['message' => 'Comment deleted.']);
    }

    protected function resource(string $id): Model
    {
        $task = Task::with('project')->findOrFail($id);
        $this->authorize('view', $task);

        return $task;
    }

    private function present(Comment $comment, int $userId): array
    {
        $deleted = $comment->trashed();

        return [
            'id' => $comment->id,
            'deleted' => $deleted,
            'body' => $deleted ? null : $comment->body,
            'author' => $deleted ? null : ($comment->user?->name ?? 'Deleted user'),
            'created_at' => $comment->created_at->toIso8601String(),
            'can_modify' => ! $deleted && $comment->user_id === $userId,
        ];
    }
}
