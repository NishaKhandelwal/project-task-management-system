<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
class SearchFilterPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user);
    }
    public function test_projects_can_be_searched_by_name(): void
    {
        $this->user->projects()->create(['name' => 'Alpha Project']);
        $this->user->projects()->create(['name' => 'Beta Project']);

        $response = $this->get(route('projects.index', [
            'search' => 'Alpha',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Alpha Project');
        $response->assertDontSee('Beta Project');
    }

    public function test_project_search_returns_no_unrelated_results(): void
    {
        $this->user->projects()->create(['name' => 'Alpha Project']);

        $response = $this->get(route('projects.index', [
            'search' => 'Nonexistent',
        ]));

        $response->assertViewHas('projects', function ($projects) {
            return $projects->total() === 0;
        });
    }

    public function test_tasks_can_be_searched_by_title(): void
    {
        $project = $this->user->projects()->create(['name' => 'Test Project']);

        $project->tasks()->createMany([
            ['title' => 'Design Homepage', 'status' => 'Pending'],
            ['title' => 'Fix Login Bug', 'status' => 'Pending'],
        ]);

        $response = $this->get(route('tasks.index', [
            'search' => 'Homepage',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Design Homepage');
        $response->assertDontSee('Fix Login Bug');
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        $project = $this->user->projects()->create(['name' => 'Test Project']);

        $project->tasks()->createMany([
            ['title' => 'Pending Task', 'status' => 'Pending'],
            ['title' => 'Completed Task', 'status' => 'Completed'],
        ]);

        $response = $this->get(route('tasks.index', [
            'status' => 'Pending',
        ]));

        $response->assertSee('Pending Task');
        $response->assertDontSee('Completed Task');
    }

    public function test_tasks_can_be_filtered_by_project(): void
    {
        $projectA = $this->user->projects()->create(['name' => 'Project Alpha']);
        $projectB = $this->user->projects()->create(['name' => 'Project Beta']);

        $projectA->tasks()->create([
            'title' => 'Alpha Task',
            'status' => 'Pending',
        ]);

        $projectB->tasks()->create([
            'title' => 'Beta Task',
            'status' => 'Pending',
        ]);

        $response = $this->get(route('tasks.index', [
            'project_id' => $projectA->id,
        ]));

        $response->assertSee('Alpha Task');
        $response->assertDontSee('Beta Task');
    }

    public function test_multiple_task_filters_can_be_applied_together(): void
    {
        $projectA = $this->user->projects()->create(['name' => 'Project Alpha']);
        $projectB = $this->user->projects()->create(['name' => 'Project Beta']);

        $projectA->tasks()->createMany([
            ['title' => 'Matching Task', 'status' => 'Pending'],
            ['title' => 'Wrong Status Task', 'status' => 'Completed'],
        ]);

        $projectB->tasks()->create([
            'title' => 'Wrong Project Task',
            'status' => 'Pending',
        ]);

        $response = $this->get(route('tasks.index', [
            'status' => 'Pending',
            'project_id' => $projectA->id,
        ]));

        $response->assertSee('Matching Task');
        $response->assertDontSee('Wrong Status Task');
        $response->assertDontSee('Wrong Project Task');
    }

    public function test_task_filter_can_return_no_results(): void
    {
        $project = $this->user->projects()->create(['name' => 'Test Project']);

        $project->tasks()->create([
            'title' => 'Pending Task',
            'status' => 'Pending',
        ]);

        $response = $this->get(route('tasks.index', [
            'status' => 'Completed',
        ]));

        $response->assertViewHas('tasks', function ($tasks) {
            return $tasks->total() === 0;
        });
    }

    public function test_projects_are_paginated(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->user->projects()->create([
                'name' => 'Project ' . $i,
            ]);
        }

        $response = $this->get(route('projects.index'));

        $response->assertViewHas('projects', function ($projects) {
            return $projects->total() === 11
                && $projects->perPage() === 10;
        });
    }

    public function test_tasks_are_paginated_and_filters_are_preserved(): void
    {
        $project = $this->user->projects()->create(['name' => 'Test Project']);

        for ($i = 1; $i <= 11; $i++) {
            $project->tasks()->create([
                'title' => 'Pending Task ' . $i,
                'status' => 'Pending',
            ]);
        }

        $response = $this->get(route('tasks.index', [
            'status' => 'Pending',
            'page' => 1,
        ]));

        $response->assertViewHas('tasks', function ($tasks) {
            return $tasks->total() === 11
                && $tasks->perPage() === 10;
        });

        $response->assertSee('status=Pending', false);
    }
}
