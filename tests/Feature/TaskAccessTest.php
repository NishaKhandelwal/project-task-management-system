<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class TaskAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_another_users_task(): void
    {
        $project = User::factory()->create()->projects()->create(['name' => 'P']);
        $task = $project->tasks()->create(['title' => 'T', 'status' => 'Pending']);

        Passport::actingAs(User::factory()->create(['role' => 'admin']), ['*']);

        $this->getJson("/api/tasks/{$task->id}")->assertOk();
    }

    public function test_assignee_is_saved_and_can_view_the_task(): void
    {
        $assignee = User::factory()->create();
        $project = User::factory()->create()->projects()->create(['name' => 'P']);

        Passport::actingAs(User::factory()->create(['role' => 'admin']), ['*']);

        $id = $this->postJson('/api/tasks', [
            'title' => 'T',
            'status' => 'Pending',
            'project_id' => $project->id,
            'assignee_id' => $assignee->id,
        ])->assertCreated()->json('task.id');

        $this->assertDatabaseHas('tasks', ['id' => $id, 'assignee_id' => $assignee->id]);

        Passport::actingAs($assignee, ['*']);

        $this->getJson("/api/tasks/{$id}")->assertOk();
    }
}
