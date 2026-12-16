<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user, 'web');

        $this->withSession([
            'oauth_tokens' => [
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
            ],
        ]);
    }

    private function paginatedResponse(array $data = []): array
    {
        return [
            'data' => $data,
            'current_page' => 1,
            'last_page' => 1,
            'per_page' => 10,
            'total' => count($data),
        ];
    }

    private function taskPayload(int $id, Project $project): array
    {
        return [
            'id' => $id,
            'title' => 'Test Task',
            'description' => 'Task description',
            'status' => 'Pending',
            'due_date' => '2026-12-25',
            'project_id' => $project->id,
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
            ],
            'created_at' => '2026-12-14T10:00:00.000000Z',
            'updated_at' => '2026-12-14T10:00:00.000000Z',
        ];
    }

    public function test_tasks_page_loads_successfully(): void
    {
        Http::fake([
            '*/api/tasks*' => Http::response([
                'tasks' => $this->paginatedResponse(),
            ]),
            '*/api/projects*' => Http::response([
                'projects' => $this->paginatedResponse(),
            ]),
        ]);

        $response = $this->get(route('tasks.index'));

        $response->assertOk();

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/api/tasks')
        );
    }

    public function test_create_task_page_loads_successfully(): void
    {
        Http::fake([
            '*/api/projects*' => Http::response([
                'projects' => $this->paginatedResponse(),
            ]),
        ]);

        $response = $this->get(route('tasks.create'));

        $response->assertOk();
    }

    public function test_task_title_is_required(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Test Project',
        ]);

        Http::fake();

        $response = $this->post(route('tasks.store'), [
            'title' => '',
            'description' => 'Some description',
            'status' => 'Pending',
            'project_id' => $project->id,
        ]);

        $response->assertSessionHasErrors('title');

        Http::assertNothingSent();
    }

    public function test_task_requires_a_valid_project(): void
    {
        Http::fake();

        $response = $this->post(route('tasks.store'), [
            'title' => 'Test Task',
            'description' => 'Task description',
            'status' => 'Pending',
            'project_id' => 9999,
        ]);

        $response->assertSessionHasErrors('project_id');

        Http::assertNothingSent();
    }

    public function test_task_status_must_be_valid(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Test Project',
        ]);

        Http::fake();

        $response = $this->post(route('tasks.store'), [
            'title' => 'Test Task',
            'description' => 'Task description',
            'status' => 'Invalid Status',
            'project_id' => $project->id,
        ]);

        $response->assertSessionHasErrors('status');

        Http::assertNothingSent();
    }

    public function test_task_details_page_loads_successfully(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Test Project',
        ]);

        Http::fake([
            '*/api/tasks/1' => Http::response([
                'task' => $this->taskPayload(1, $project),
            ]),
        ]);

        $response = $this->get(route('tasks.show', 1));

        $response->assertOk()
            ->assertSee('Test Task')
            ->assertSee('Test Project');
    }

    public function test_task_can_be_updated(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Test Project',
        ]);

        $updatedTask = $this->taskPayload(1, $project);
        $updatedTask['title'] = 'Updated Task';
        $updatedTask['description'] = 'Updated description';
        $updatedTask['status'] = 'In Progress';

        Http::fake([
            '*/api/tasks/1' => Http::response([
                'task' => $updatedTask,
            ]),
        ]);

        $response = $this->put(route('tasks.update', 1), [
            'title' => 'Updated Task',
            'description' => 'Updated description',
            'status' => 'In Progress',
            'due_date' => '2026-12-25',
            'project_id' => $project->id,
        ]);

        $response->assertRedirect(route('tasks.show', 1));

        Http::assertSent(fn ($request) =>
            $request->method() === 'PUT'
            && str_contains($request->url(), '/api/tasks/1')
            && $request['title'] === 'Updated Task'
        );
    }

    public function test_task_can_be_deleted(): void
    {
        Http::fake([
            '*/api/tasks/1' => Http::response([], 200),
        ]);

        $response = $this->delete(route('tasks.destroy', 1));

        $response->assertRedirect(route('tasks.index'))
            ->assertSessionHas('success');

        Http::assertSent(fn ($request) =>
            $request->method() === 'DELETE'
            && str_contains($request->url(), '/api/tasks/1')
        );
    }

    public function test_task_belongs_to_a_project(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Relationship Test Project',
        ]);

        $task = $project->tasks()->create([
            'title' => 'Relationship Test Task',
            'status' => 'Pending',
        ]);

        $this->assertEquals($project->id, $task->project->id);
    }

    public function test_user_cannot_view_another_users_task(): void
    {
        Http::fake([
            '*/api/tasks/1' => Http::response([
                'message' => 'Not Found',
            ], 404),
        ]);

        $response = $this->get(route('tasks.show', 1));

        $response->assertNotFound();
    }

    public function test_user_cannot_edit_another_users_task(): void
    {
        Http::fake([
            '*/api/tasks/1' => Http::response([
                'message' => 'Not Found',
            ], 404),
        ]);

        $response = $this->get(route('tasks.edit', 1));

        $response->assertNotFound();
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $ownProject = $this->user->projects()->create([
            'name' => 'My Project',
        ]);

        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other Users Project',
        ]);

        $otherTask = $otherProject->tasks()->create([
            'title' => 'Other Users Task',
            'status' => 'Pending',
        ]);

        Http::fake([
            "*/api/tasks/{$otherTask->id}" => Http::response([
                'message' => 'Not Found',
            ], 404),
        ]);

        $response = $this->put(route('tasks.update', $otherTask->id), [
            'title' => 'Modified Task',
            'description' => 'Attempted unauthorized update',
            'status' => 'Completed',
            'project_id' => $ownProject->id,
        ]);

        $response->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $otherTask->id,
            'title' => 'Other Users Task',
            'status' => 'Pending',
            'project_id' => $otherProject->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_task(): void
    {
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other Users Project',
        ]);

        $otherTask = $otherProject->tasks()->create([
            'title' => 'Other Users Task',
            'status' => 'Pending',
        ]);

        Http::fake([
            "*/api/tasks/{$otherTask->id}" => Http::response([
                'message' => 'Not Found',
            ], 404),
        ]);

        $response = $this->delete(route('tasks.destroy', $otherTask->id));

        $response->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $otherTask->id,
            'title' => 'Other Users Task',
        ]);
    }

    public function test_user_cannot_create_task_under_another_users_project(): void
    {
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other Users Project',
        ]);

        Http::fake();

        $response = $this->post(route('tasks.store'), [
            'title' => 'Unauthorized Task',
            'description' => 'Should not be created',
            'status' => 'Pending',
            'project_id' => $otherProject->id,
        ]);

        $response->assertSessionHasErrors('project_id');

        Http::assertNothingSent();
    }

    public function test_user_cannot_move_task_to_another_users_project(): void
    {
        $ownProject = $this->user->projects()->create([
            'name' => 'My Project',
        ]);

        $ownTask = $ownProject->tasks()->create([
            'title' => 'My Task',
            'status' => 'Pending',
        ]);

        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other Users Project',
        ]);

        Http::fake();

        $response = $this->put(route('tasks.update', $ownTask->id), [
            'title' => 'My Task',
            'description' => 'Attempted project transfer',
            'status' => 'Pending',
            'project_id' => $otherProject->id,
        ]);

        $response->assertSessionHasErrors('project_id');

        Http::assertNothingSent();

        $this->assertDatabaseHas('tasks', [
            'id' => $ownTask->id,
            'project_id' => $ownProject->id,
        ]);
    }
}
