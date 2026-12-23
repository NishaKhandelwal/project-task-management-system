<?php

namespace Tests\Feature\Api;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class TaskCommentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->task = $this->owner->projects()->create(['name' => 'P'])
            ->tasks()->create(['title' => 'T', 'status' => 'Pending']);

        Passport::actingAs($this->owner, ['*']);
    }

    private function url(Task $task): string
    {
        return "/api/tasks/{$task->id}/comments";
    }

    public function test_replies_survive_deleting_the_parent(): void
    {
        $this->postJson($this->url($this->task), ['body' => 'First'])->assertCreated();
        $id = $this->task->comments()->value('id');

        $this->postJson($this->url($this->task), ['body' => 'Reply', 'parent_id' => $id])
            ->assertCreated();

        $this->deleteJson($this->url($this->task)."/{$id}")->assertOk();

        $this->getJson($this->url($this->task))
            ->assertJsonPath('comments.0.deleted', true)
            ->assertJsonPath('comments.0.body', null)
            ->assertJsonPath('comments.0.replies.0.body', 'Reply');
    }

    public function test_reply_cannot_point_at_another_tasks_comment(): void
    {
        $other = $this->task->project->tasks()->create(['title' => 'O', 'status' => 'Pending']);
        $this->postJson($this->url($other), ['body' => 'Elsewhere'])->assertCreated();

        $this->postJson($this->url($this->task), [
            'body' => 'Bad',
            'parent_id' => $other->comments()->value('id'),
        ])->assertUnprocessable();
    }

    public function test_access_and_ownership_are_enforced(): void
    {
        $this->postJson($this->url($this->task), ['body' => 'Mine'])->assertCreated();
        $id = $this->task->comments()->value('id');

        Passport::actingAs(User::factory()->create(), ['*']);
        $this->getJson($this->url($this->task))->assertNotFound();

        Passport::actingAs(User::factory()->create(['role' => 'admin']), ['*']);
        $this->getJson($this->url($this->task))->assertOk();
        $this->putJson($this->url($this->task)."/{$id}", ['body' => 'Changed'])
            ->assertForbidden();
    }
}
