<?php

namespace App\Models\Concerns;

use App\Models\Comment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasComments
{
    protected static function bootHasComments(): void
    {
        // No foreign key links comments to tasks/projects, so clean up here.
        static::deleting(function ($model) {
            $model->comments()->withTrashed()->forceDelete();
        });
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
