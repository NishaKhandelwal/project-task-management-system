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

    public function test_admin_can_change_roles_and_project_owners(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $project = User::factory()->create()->projects()->create(['name' => 'P']);

        Passport::actingAs($admin, ['*']);

        $this->putJson("/api/projects/{$project->id}", ['name' => 'New', 'user_id' => $user->id])->assertOk();
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'user_id' => $user->id]);

        $this->patchJson("/api/admin/users/{$user->id}/role", ['role' => 'admin'])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'admin']);
        $this->patchJson("/api/admin/users/{$admin->id}/role", ['role' => 'user'])->assertForbidden();
    }

    public function test_account_with_projects_cannot_be_deleted(): void
    {
        $owner = User::factory()->create();
        $owner->projects()->create(['name' => 'P']);

        Passport::actingAs($owner, ['*']);

        $this->deleteJson('/api/profile', ['current_password' => 'password'])->assertUnprocessable();
        $this->assertDatabaseHas('users', ['id' => $owner->id]);
    }

    public function test_account_with_unfinished_tasks_cannot_be_deleted(): void
    {
        $assignee = User::factory()->create();
        User::factory()->create()->projects()->create(['name' => 'P'])
            ->tasks()->create(['title' => 'T', 'status' => 'Pending', 'assignee_id' => $assignee->id]);

        Passport::actingAs($assignee, ['*']);

        $this->deleteJson('/api/profile', ['current_password' => 'password'])->assertUnprocessable();
    }

    public function test_a_new_assignment_is_reported_once(): void
    {
        $assignee = User::factory()->create();
        $task = User::factory()->create()->projects()->create(['name' => 'P'])
            ->tasks()->create(['title' => 'T', 'status' => 'Pending']);

        Passport::actingAs(User::factory()->create(['role' => 'admin']), ['*']);
        $this->patchJson("/api/tasks/{$task->id}", ['assignee_id' => $assignee->id])->assertOk();

        Passport::actingAs($assignee, ['*']);
        $this->postJson('/api/tasks/new-assignments')->assertJsonPath('tasks.0.id', $task->id);
        $this->postJson('/api/tasks/new-assignments')->assertJsonCount(0, 'tasks');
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
