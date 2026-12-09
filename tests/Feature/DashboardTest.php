<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class DashboardTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }
    public function test_dashboard_loads_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_dashboard_displays_correct_statistics(): void
    {
        $project = Project::create([
            'name' => 'Test Project',
        ]);

        $project->tasks()->createMany([
            ['title' => 'Pending Task', 'status' => 'Pending'],
            ['title' => 'In Progress Task', 'status' => 'In Progress'],
            ['title' => 'Completed Task', 'status' => 'Completed'],
        ]);

        $response = $this->get('/');

        $response->assertViewHas('totalProjects', 1);
        $response->assertViewHas('totalTasks', 3);
        $response->assertViewHas('pendingTasks', 1);
        $response->assertViewHas('inProgressTasks', 1);
        $response->assertViewHas('completedTasks', 1);
    }

    public function test_dashboard_displays_recent_projects_and_tasks(): void
    {
        $project = Project::create([
            'name' => 'Recent Test Project',
        ]);

        $project->tasks()->create([
            'title' => 'Recent Test Task',
            'status' => 'Pending',
        ]);

        $response = $this->get('/');

        $response->assertSee('Recent Test Project');
        $response->assertSee('Recent Test Task');
    }
}