<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
class TaskTest extends TestCase
{
    use RefreshDatabase;
    protected User $user;
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user,'web');
    }

    public function test_tasks_page_loads_successfully(): void
    {
        $response = $this->get(route('tasks.index'));

        $response->assertStatus(200);
    }

    public function test_create_task_page_loads_successfully(): void
    {
        $response = $this->get(route('tasks.create'));

        $response->assertStatus(200);
    }

    public function test_task_title_is_required(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Test Project',
        ]);

        $response = $this->post(route('tasks.store'), [
            'title' => '',
            'description' => 'Some description',
            'status' => 'Pending',
            'project_id' => $project->id,
        ]);

        $response->assertSessionHasErrors('title');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_requires_a_valid_project(): void
    {
        $response = $this->post(route('tasks.store'), [
            'title' => 'Test Task',
            'description' => 'Task description',
            'status' => 'Pending',
            'project_id' => 9999,
        ]);

        $response->assertSessionHasErrors('project_id');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_status_must_be_valid(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Test Project',
        ]);

        $response = $this->post(route('tasks.store'), [
            'title' => 'Test Task',
            'description' => 'Task description',
            'status' => 'Invalid Status',
            'project_id' => $project->id,
        ]);

        $response->assertSessionHasErrors('status');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_details_page_loads_successfully(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Test Project',
        ]);

        $task = $project->tasks()->create([
            'title' => 'Test Task',
            'status' => 'Pending',
        ]);

        $response = $this->get(route('tasks.show', $task));

        $response->assertStatus(200);
    }

    public function test_task_can_be_updated(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Test Project',
        ]);

        $task = $project->tasks()->create([
            'title' => 'Old Task',
            'status' => 'Pending',
        ]);

        $response = $this->put(route('tasks.update', $task), [
            'title' => 'Updated Task',
            'description' => 'Updated description',
            'status' => 'In Progress',
            'due_date' => '2026-12-25',
            'project_id' => $project->id,
        ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated Task',
            'status' => 'In Progress',
        ]);

        $response->assertRedirect(route('tasks.show', $task));
    }

    public function test_task_can_be_deleted(): void
    {
        $project = $this->user->projects()->create([
            'name' => 'Test Project',
        ]);

        $task = $project->tasks()->create([
            'title' => 'Task to Delete',
            'status' => 'Pending',
        ]);

        $response = $this->delete(route('tasks.destroy', $task));

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);

        $response->assertRedirect(route('tasks.index'));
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
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other Users Project',
        ]);

        $otherTask = $otherProject->tasks()->create([
            'title' => 'Other Users Task',
            'status' => 'Pending',
        ]);

        $response = $this->get(route('tasks.show', $otherTask));

        $response->assertNotFound();
    }

    public function test_user_cannot_edit_another_users_task(): void
    {
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other Users Project',
        ]);

        $otherTask = $otherProject->tasks()->create([
            'title' => 'Other Users Task',
            'status' => 'Pending',
        ]);

        $response = $this->get(route('tasks.edit', $otherTask));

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

        $response = $this->put(route('tasks.update', $otherTask), [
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

        $response = $this->delete(route('tasks.destroy', $otherTask));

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

        $response = $this->post(route('tasks.store'), [
            'title' => 'Unauthorized Task',
            'description' => 'Should not be created',
            'status' => 'Pending',
            'project_id' => $otherProject->id,
        ]);

        $response->assertSessionHasErrors('project_id');

        $this->assertDatabaseMissing('tasks', [
            'title' => 'Unauthorized Task',
        ]);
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

        $response = $this->put(route('tasks.update', $ownTask), [
            'title' => 'My Task',
            'description' => 'Attempted project transfer',
            'status' => 'Pending',
            'project_id' => $otherProject->id,
        ]);

        $response->assertSessionHasErrors('project_id');

        $this->assertDatabaseHas('tasks', [
            'id' => $ownTask->id,
            'project_id' => $ownProject->id,
        ]);
    }
}

