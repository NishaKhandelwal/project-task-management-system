<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user);
    }
    public function test_dashboard_loads_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_dashboard_displays_correct_statistics(): void
    {
        $project = $this->user->projects()->create([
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
        $project = $this->user->projects()->create([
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
    public function test_dashboard_displays_only_the_authenticated_users_data(): void
    {
        // Create a project and tasks for the logged-in user.
        $ownProject = $this->user->projects()->create([
            'name' => 'My Project',
        ]);

        $ownProject->tasks()->create([
            'title' => 'My Task',
            'status' => 'Pending',
        ]);

        // Create another user and their project and task.
        $otherUser = User::factory()->create();

        $otherProject = $otherUser->projects()->create([
            'name' => 'Other User Project',
        ]);

        $otherProject->tasks()->create([
            'title' => 'Other User Task',
            'status' => 'Completed',
        ]);

        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);

        // Only the authenticated user's statistics should be counted.
        $response->assertViewHas('totalProjects', 1);
        $response->assertViewHas('totalTasks', 1);
        $response->assertViewHas('pendingTasks', 1);
        $response->assertViewHas('inProgressTasks', 0);
        $response->assertViewHas('completedTasks', 0);

        // Only the authenticated user's records should be displayed.
        $response->assertSee('My Project');
        $response->assertSee('My Task');
        $response->assertDontSee('Other User Project');
        $response->assertDontSee('Other User Task');
    }
}