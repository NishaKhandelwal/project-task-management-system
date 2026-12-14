<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->actingAs($this->user);

        $this->withSession([
            'oauth_tokens' => [
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
            ],
        ]);
    }

    private function fakeDashboardApi(array $data = []): void
    {
        $defaultData = [
            'total_projects' => 0,
            'total_tasks' => 0,
            'pending_tasks' => 0,
            'in_progress_tasks' => 0,
            'completed_tasks' => 0,
            'recent_projects' => [],
            'recent_tasks' => [],
        ];

        Http::fake([
            rtrim(config('app.url'), '/') . '/api/dashboard' =>
                Http::response(array_merge($defaultData, $data), 200),
        ]);
    }

    public function test_dashboard_loads_successfully(): void
    {
        $this->fakeDashboardApi();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('dashboard');
    }

    public function test_dashboard_displays_correct_statistics(): void
    {
        $this->fakeDashboardApi([
            'total_projects' => 1,
            'total_tasks' => 3,
            'pending_tasks' => 1,
            'in_progress_tasks' => 1,
            'completed_tasks' => 1,
        ]);

        $response = $this->get('/');

        $response->assertOk();

        $response->assertViewHas('totalProjects', 1);
        $response->assertViewHas('totalTasks', 3);
        $response->assertViewHas('pendingTasks', 1);
        $response->assertViewHas('inProgressTasks', 1);
        $response->assertViewHas('completedTasks', 1);
    }

    public function test_dashboard_displays_recent_projects_and_tasks(): void
    {
        $this->fakeDashboardApi([
            'recent_projects' => [
                [
                    'id' => 1,
                    'name' => 'Recent Test Project',
                    'description' => 'Test description',
                    'tasks_count' => 1,
                ],
            ],
            'recent_tasks' => [
                [
                    'id' => 1,
                    'title' => 'Recent Test Task',
                    'status' => 'Pending',
                    'project' => [
                        'id' => 1,
                        'name' => 'Recent Test Project',
                    ],
                ],
            ],
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Recent Test Project');
        $response->assertSee('Recent Test Task');
    }

    public function test_dashboard_displays_only_records_returned_by_the_api(): void
    {
        $this->fakeDashboardApi([
            'total_projects' => 1,
            'total_tasks' => 1,
            'pending_tasks' => 1,
            'in_progress_tasks' => 0,
            'completed_tasks' => 0,
            'recent_projects' => [
                [
                    'id' => 1,
                    'name' => 'My Project',
                    'tasks_count' => 1,
                ],
            ],
            'recent_tasks' => [
                [
                    'id' => 1,
                    'title' => 'My Task',
                    'status' => 'Pending',
                    'project' => [
                        'id' => 1,
                        'name' => 'My Project',
                    ],
                ],
            ],
        ]);

        $response = $this->get(route('dashboard'));

        $response->assertOk();

        $response->assertViewHas('totalProjects', 1);
        $response->assertViewHas('totalTasks', 1);
        $response->assertViewHas('pendingTasks', 1);
        $response->assertViewHas('inProgressTasks', 0);
        $response->assertViewHas('completedTasks', 0);

        $response->assertSee('My Project');
        $response->assertSee('My Task');
        $response->assertDontSee('Other User Project');
        $response->assertDontSee('Other User Task');
    }
}
