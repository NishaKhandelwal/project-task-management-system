<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_task_can_be_created(): void
    {
        $project = Project::create([
            'name' => 'Website Development',
        ]);

        $response = $this->post(route('tasks.store'), [
            'title' => 'Design Homepage',
            'description' => 'Create the homepage design',
            'status' => 'Pending',
            'due_date' => '2026-12-20',
            'project_id' => $project->id,
        ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Design Homepage',
            'project_id' => $project->id,
        ]);

        $task = Task::where('title', 'Design Homepage')->first();

        $response->assertRedirect(route('projects.show', $project));
    }

    public function test_task_title_is_required(): void
    {
        $project = Project::create([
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
        $project = Project::create([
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
        $project = Project::create([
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
        $project = Project::create([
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
        $project = Project::create([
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
        $project = Project::create([
            'name' => 'Relationship Test Project',
        ]);

        $task = $project->tasks()->create([
            'title' => 'Relationship Test Task',
            'status' => 'Pending',
        ]);

        $this->assertEquals($project->id, $task->project->id);
    }
}

