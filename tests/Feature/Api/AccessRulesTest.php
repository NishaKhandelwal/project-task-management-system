<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class AccessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignee_access_follows_the_current_assignment(): void
    {
        $assignee = User::factory()->create();
        $project = User::factory()->create()->projects()->create(['name' => 'P']);
        $mine = $project->tasks()->create(['title' => 'Mine', 'status' => 'Pending', 'assignee_id' => $assignee->id]);
        $project->tasks()->create(['title' => 'Other', 'status' => 'Pending']);

        Passport::actingAs($assignee, ['*']);

        $this->getJson("/api/projects/{$project->id}")->assertOk()->assertJsonCount(1, 'project.tasks');
        $this->postJson("/api/projects/{$project->id}/comments", ['body' => 'Hi'])->assertCreated();
        $this->patchJson("/api/tasks/{$mine->id}", ['status' => 'Completed'])->assertOk();
        $this->patchJson("/api/tasks/{$mine->id}", ['title' => 'New'])->assertForbidden();
        $this->deleteJson("/api/tasks/{$mine->id}")->assertNotFound();

        $mine->update(['assignee_id' => null]);
        $this->getJson("/api/projects/{$project->id}")->assertNotFound();
    }

    public function test_admin_can_reassign_a_task(): void
    {
        $user = User::factory()->create();
        $task = User::factory()->create()->projects()->create(['name' => 'P'])
            ->tasks()->create(['title' => 'T', 'status' => 'Pending']);

        Passport::actingAs(User::factory()->create(['role' => 'admin']), ['*']);

        $this->patchJson("/api/tasks/{$task->id}", ['assignee_id' => $user->id])->assertOk();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'assignee_id' => $user->id]);
    }
}
