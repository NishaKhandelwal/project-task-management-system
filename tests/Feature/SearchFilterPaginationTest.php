<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearchFilterPaginationTest extends TestCase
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

    private function pagination(array $data = [], ?int $total = null): array
    {
        return [
            'data' => $data,
            'current_page' => 1,
            'last_page' => (int) ceil(($total ?? count($data)) / 10),
            'per_page' => 10,
            'total' => $total ?? count($data),
        ];
    }

    private function projectData(int $id, string $name): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'description' => null,
            'tasks_count' => 0,
        ];
    }

    private function taskData(
        int $id,
        string $title,
        string $status,
        int $projectId,
        string $projectName,
        ?int $assigneeId = null
    ): array {
        return [
            'id' => $id,
            'title' => $title,
            'description' => 'Test task description',
            'status' => $status,
            'due_date' => null,
            'project_id' => $projectId,
            'assignee_id' => $assigneeId,
            'project' => [
                'id' => $projectId,
                'name' => $projectName,
            ],
            'created_at' => '2026-12-14T10:00:00.000000Z',
            'updated_at' => '2026-12-14T10:00:00.000000Z',
        ];
    }

    private function requestHasQuery($request, array $expected): bool
    {
        parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

        foreach ($expected as $key => $value) {
            if (($query[$key] ?? null) != $value) {
                return false;
            }
        }

        return true;
    }

    public function test_projects_can_be_searched_by_name(): void
    {
        Http::fake([
            '*/api/projects*' => Http::response([
                'projects' => $this->pagination([
                    $this->projectData(1, 'Alpha Project'),
                ]),
            ]),
        ]);

        $response = $this->get(route('projects.index', [
            'search' => 'Alpha',
        ]));

        $response->assertOk()
            ->assertSee('Alpha Project')
            ->assertDontSee('Beta Project');

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/api/projects')
            && $this->requestHasQuery($request, ['search' => 'Alpha'])
        );
    }

    public function test_project_search_returns_no_unrelated_results(): void
    {
        Http::fake([
            '*/api/projects*' => Http::response([
                'projects' => $this->pagination([], 0),
            ]),
        ]);

        $response = $this->get(route('projects.index', [
            'search' => 'Nonexistent',
        ]));

        $response->assertViewHas('projects', function ($projects) {
            return $projects->total() === 0;
        });

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/api/projects')
            && $this->requestHasQuery($request, ['search' => 'Nonexistent'])
        );
    }

    public function test_tasks_can_be_searched_by_title(): void
    {
        Http::fake([
            '*/api/tasks*' => Http::response([
                'tasks' => $this->pagination([
                    $this->taskData(1, 'Design Homepage', 'Pending', 1, 'Test Project'),
                ]),
            ]),
            '*/api/projects*' => Http::response([
                'projects' => $this->pagination([
                    $this->projectData(1, 'Test Project'),
                ]),
            ]),
        ]);

        $response = $this->get(route('tasks.index', [
            'search' => 'Homepage',
        ]));

        $response->assertOk()
            ->assertSee('Design Homepage')
            ->assertDontSee('Fix Login Bug');

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/api/tasks')
            && $this->requestHasQuery($request, ['search' => 'Homepage'])
        );
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        Http::fake([
            '*/api/tasks*' => Http::response([
                'tasks' => $this->pagination([
                    $this->taskData(1, 'Pending Task', 'Pending', 1, 'Test Project'),
                ]),
            ]),
            '*/api/projects*' => Http::response([
                'projects' => $this->pagination([
                    $this->projectData(1, 'Test Project'),
                ]),
            ]),
        ]);

        $response = $this->get(route('tasks.index', [
            'status' => 'Pending',
        ]));

        $response->assertSee('Pending Task')
            ->assertDontSee('Completed Task');

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/api/tasks')
            && $this->requestHasQuery($request, ['status' => 'Pending'])
        );
    }

    public function test_tasks_can_be_filtered_by_project(): void
    {
        Http::fake([
            '*/api/tasks*' => Http::response([
                'tasks' => $this->pagination([
                    $this->taskData(1, 'Alpha Task', 'Pending', 1, 'Project Alpha'),
                ]),
            ]),
            '*/api/projects*' => Http::response([
                'projects' => $this->pagination([
                    $this->projectData(1, 'Project Alpha'),
                    $this->projectData(2, 'Project Beta'),
                ]),
            ]),
        ]);

        $response = $this->get(route('tasks.index', [
            'project_id' => 1,
        ]));

        $response->assertSee('Alpha Task')
            ->assertDontSee('Beta Task');

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/api/tasks')
            && $this->requestHasQuery($request, ['project_id' => 1])
        );
    }

    public function test_multiple_task_filters_can_be_applied_together(): void
    {
        Http::fake([
            '*/api/tasks*' => Http::response([
                'tasks' => $this->pagination([
                    $this->taskData(1, 'Matching Task', 'Pending', 1, 'Project Alpha'),
                ]),
            ]),
            '*/api/projects*' => Http::response([
                'projects' => $this->pagination([
                    $this->projectData(1, 'Project Alpha'),
                    $this->projectData(2, 'Project Beta'),
                ]),
            ]),
        ]);

        $response = $this->get(route('tasks.index', [
            'status' => 'Pending',
            'project_id' => 1,
        ]));

        $response->assertSee('Matching Task')
            ->assertDontSee('Wrong Status Task')
            ->assertDontSee('Wrong Project Task');

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/api/tasks')
            && $this->requestHasQuery($request, [
                'status' => 'Pending',
                'project_id' => 1,
            ])
        );
    }

    public function test_task_filter_can_return_no_results(): void
    {
        Http::fake([
            '*/api/tasks*' => Http::response([
                'tasks' => $this->pagination([], 0),
            ]),
            '*/api/projects*' => Http::response([
                'projects' => $this->pagination([
                    $this->projectData(1, 'Test Project'),
                ]),
            ]),
        ]);

        $response = $this->get(route('tasks.index', [
            'status' => 'Completed',
        ]));

        $response->assertViewHas('tasks', function ($tasks) {
            return $tasks->total() === 0;
        });

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/api/tasks')
            && $this->requestHasQuery($request, ['status' => 'Completed'])
        );
    }

    public function test_projects_are_paginated(): void
    {
        $projects = [];

        for ($i = 1; $i <= 10; $i++) {
            $projects[] = $this->projectData($i, 'Project ' . $i);
        }

        Http::fake([
            '*/api/projects*' => Http::response([
                'projects' => $this->pagination($projects, 11),
            ]),
        ]);

        $response = $this->get(route('projects.index'));

        $response->assertViewHas('projects', function ($projects) {
            return $projects->total() === 11
                && $projects->perPage() === 10;
        });
    }

    public function test_tasks_are_paginated_and_filters_are_preserved(): void
    {
        $tasks = [];

        for ($i = 1; $i <= 10; $i++) {
            $tasks[] = $this->taskData(
                $i,
                'Pending Task ' . $i,
                'Pending',
                1,
                'Test Project'
            );
        }

        Http::fake([
            '*/api/tasks*' => Http::response([
                'tasks' => $this->pagination($tasks, 11),
            ]),
            '*/api/projects*' => Http::response([
                'projects' => $this->pagination([
                    $this->projectData(1, 'Test Project'),
                ]),
            ]),
        ]);

        $response = $this->get(route('tasks.index', [
            'status' => 'Pending',
            'page' => 1,
        ]));

        $response->assertViewHas('tasks', function ($tasks) {
            return $tasks->total() === 11
                && $tasks->perPage() === 10;
        });

        $response->assertSee('status=Pending', false);

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/api/tasks')
            && $this->requestHasQuery($request, [
                'status' => 'Pending',
                'page' => 1,
            ])
        );
    }
}
