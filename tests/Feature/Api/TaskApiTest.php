<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->project = $this->user->projects()->create([
            'name' => 'Test Project',
            'description' => 'Project for API tests.',
        ]);

        Passport::actingAs($this->user, ['*']);
    }

    private function createTask(array $attributes = []): \App\Models\Task
    {
        return $this->project->tasks()->create(array_merge([
            'title' => 'Test Task',
            'description' => 'Task description.',
            'status' => 'Pending',
            'due_date' => '2026-12-20',
        ], $attributes));
    }

    public function test_authenticated_user_can_list_own_tasks(): void
    {
        $task = $this->createTask();

        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other Project',
            'description' => 'Another user project.',
        ]);

        $otherProject->tasks()->create([
            'title' => 'Other User Task',
            'description' => 'Private task.',
            'status' => 'Pending',
        ]);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonFragment([
                'title' => 'Test Task',
            ])
            ->assertJsonMissing([
                'title' => 'Other User Task',
            ]);
    }

    public function test_user_can_create_a_task_in_own_project(): void
    {
        $this->postJson('/api/tasks', [
            'title' => 'New API Task',
            'description' => 'Created through API.',
            'status' => 'Pending',
            'due_date' => '2026-12-20',
            'project_id' => $this->project->id,
        ])->assertCreated()
            ->assertJsonPath('task.title', 'New API Task');

        $this->assertDatabaseHas('tasks', [
            'title' => 'New API Task',
            'project_id' => $this->project->id,
        ]);
    }

    public function test_task_creation_requires_a_title(): void
    {
        $this->postJson('/api/tasks', [
            'status' => 'Pending',
            'project_id' => $this->project->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_user_cannot_create_task_in_another_users_project(): void
    {
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Private Project',
            'description' => 'Another user project.',
        ]);

        $this->postJson('/api/tasks', [
            'title' => 'Unauthorized Task',
            'description' => 'Should not be created.',
            'status' => 'Pending',
            'project_id' => $otherProject->id,
        ])->assertUnprocessable();

        $this->assertDatabaseMissing('tasks', [
            'title' => 'Unauthorized Task',
        ]);
    }

    public function test_user_can_view_own_task(): void
    {
        $task = $this->createTask();

        $this->getJson("/api/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('task.id', $task->id);
    }

    public function test_user_cannot_view_another_users_task(): void
    {
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Private Project',
            'description' => 'Private.',
        ]);

        $task = $otherProject->tasks()->create([
            'title' => 'Private Task',
            'description' => 'Not accessible.',
            'status' => 'Pending',
        ]);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertNotFound();
    }

    public function test_user_can_update_own_task(): void
    {
        $task = $this->createTask();

        $this->patchJson("/api/tasks/{$task->id}", [
            'status' => 'In Progress',
        ])->assertOk()
            ->assertJsonPath('task.status', 'In Progress');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'In Progress',
        ]);
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Private Project',
            'description' => 'Private.',
        ]);

        $task = $otherProject->tasks()->create([
            'title' => 'Private Task',
            'description' => 'Not accessible.',
            'status' => 'Pending',
        ]);

        $this->patchJson("/api/tasks/{$task->id}", [
            'status' => 'Completed',
        ])->assertNotFound();
    }

    public function test_user_cannot_move_task_into_another_users_project(): void
    {
        $task = $this->createTask();

        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other Project',
            'description' => 'Private.',
        ]);

        $this->patchJson("/api/tasks/{$task->id}", [
            'project_id' => $otherProject->id,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $this->project->id,
        ]);
    }

    public function test_user_can_delete_own_task(): void
    {
        $task = $this->createTask();

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertOk();

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_task(): void
    {
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Private Project',
            'description' => 'Private.',
        ]);

        $task = $otherProject->tasks()->create([
            'title' => 'Private Task',
            'description' => 'Not accessible.',
            'status' => 'Pending',
        ]);

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_user_can_filter_tasks_by_status(): void
    {
        $this->createTask([
            'title' => 'Pending Task',
            'status' => 'Pending',
        ]);

        $this->createTask([
            'title' => 'Completed Task',
            'status' => 'Completed',
        ]);

        $this->getJson('/api/tasks?status=Completed')
            ->assertOk()
            ->assertJsonFragment([
                'title' => 'Completed Task',
            ])
            ->assertJsonMissing([
                'title' => 'Pending Task',
            ]);
    }

    public function test_user_can_search_tasks(): void
    {
        $this->createTask([
            'title' => 'Laravel API Development',
        ]);

        $this->createTask([
            'title' => 'Database Assignment',
        ]);

        $this->getJson('/api/tasks?search=Laravel')
            ->assertOk()
            ->assertJsonFragment([
                'title' => 'Laravel API Development',
            ])
            ->assertJsonMissing([
                'title' => 'Database Assignment',
            ]);
    }

    public function test_user_cannot_filter_tasks_using_another_users_project(): void
    {
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other Project',
            'description' => 'Private.',
        ]);

        $this->getJson("/api/tasks?project_id={$otherProject->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');
    }
}
