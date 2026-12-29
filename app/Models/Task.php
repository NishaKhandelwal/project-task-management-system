<?php

namespace App\Models;

use App\Models\Concerns\HasComments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasComments;

    protected $fillable = [
        'title',
        'description',
        'status',
        'due_date',
        'project_id',
        'assignee_id',
    ];

    protected static function booted(): void
    {
        static::saving(function (Task $task) {
            if ($task->isDirty('assignee_id')) {
                // No pop-up when you assign a task to yourself.
                $task->assignment_seen_at = $task->assignee_id === auth()->id() ? now() : null;
            }
            // Delete one by one so each stored file is removed too.
            static::deleting(fn (Task $task) => $task->attachments->each->delete());
        });
    }

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
        public function attachments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Attachment::class);
    }
}
