<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProjectTest extends TestCase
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

    private function fakeApi(
        string $method,
        string $endpoint,
        array $data,
        int $status = 200
    ): void {
        $url = rtrim(config('app.url'), '/') . '/api/' . ltrim($endpoint, '/');

        Http::fake([
            $url => Http::response($data, $status),
        ]);
    }

    private function projectResponse(array $project = []): array
    {
        return [
            'project' => array_merge([
                'id' => 1,
                'name' => 'Test Project',
                'description' => 'Test description',
                'tasks' => [],
                'tasks_count' => 0,
            ], $project),
        ];
    }

    public function test_projects_page_loads_successfully(): void
    {
        $this->fakeApi('GET', 'projects', [
            'projects' => [
                'data' => [],
                'total' => 0,
                'per_page' => 10,
                'current_page' => 1,
            ],
        ]);

        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertViewIs('projects.index');
    }

    public function test_create_project_page_loads_successfully(): void
    {
        $response = $this->get(route('projects.create'));

        $response->assertOk();
    }

    public function test_project_can_be_created(): void
    {
        $this->fakeApi('POST', 'projects', [
            'message' => 'Project created successfully.',
            'project' => [
                'id' => 1,
                'name' => 'Website Development',
                'description' => 'Developing a company website',
            ],
        ], 201);

        $response = $this->post(route('projects.store'), [
            'name' => 'Website Development',
            'description' => 'Developing a company website',
        ]);

        $response->assertRedirect(route('projects.index'));

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && str_ends_with($request->url(), '/api/projects')
                && $request['name'] === 'Website Development'
                && $request->hasHeader('Authorization', 'Bearer test-access-token');
        });
    }

    public function test_project_name_is_required(): void
    {
        $response = $this->post(route('projects.store'), [
            'name' => '',
            'description' => 'Some description',
        ]);

        $response->assertSessionHasErrors('name');

        Http::assertNothingSent();
    }

    public function test_project_details_page_loads_successfully(): void
    {
        $this->fakeApi('GET', 'projects/1', $this->projectResponse());

        $response = $this->get(route('projects.show', 1));

        $response->assertOk();
        $response->assertViewIs('projects.show');
    }

    public function test_project_can_be_updated(): void
    {
        $this->fakeApi('PUT', 'projects/1', [
            'message' => 'Project updated successfully.',
            'project' => [
                'id' => 1,
                'name' => 'Updated Project Name',
                'description' => 'Updated description',
            ],
        ]);

        $response = $this->put(route('projects.update', 1), [
            'name' => 'Updated Project Name',
            'description' => 'Updated description',
        ]);

        $response->assertRedirect(route('projects.show', 1));
    }

    public function test_project_can_be_deleted_when_it_has_no_tasks(): void
    {
        $this->fakeApi('DELETE', 'projects/1', [
            'message' => 'Project deleted successfully.',
        ]);

        $response = $this->delete(route('projects.destroy', 1));

        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('success');
    }

    public function test_project_cannot_be_deleted_when_it_has_tasks(): void
    {
        $this->fakeApi('DELETE', 'projects/1', [
            'message' => 'This project has tasks and cannot be deleted. Please reassign or complete its tasks first.',
        ], 422);

        $response = $this->delete(route('projects.destroy', 1));

        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('error');
    }

    public function test_user_cannot_view_another_users_project(): void
    {
        $this->fakeApi('GET', 'projects/2', [
            'message' => 'Not Found',
        ], 404);

        $response = $this->get(route('projects.show', 2));

        $response->assertNotFound();
    }

    public function test_user_cannot_edit_another_users_project(): void
    {
        $this->fakeApi('GET', 'projects/2', [
            'message' => 'Not Found',
        ], 404);

        $response = $this->get(route('projects.edit', 2));

        $response->assertNotFound();
    }

    public function test_user_cannot_update_another_users_project(): void
    {
        $this->fakeApi('PUT', 'projects/2', [
            'message' => 'Not Found',
        ], 404);

        $response = $this->put(route('projects.update', 2), [
            'name' => 'Modified Project',
            'description' => 'Attempted unauthorized update',
        ]);

        $response->assertNotFound();
    }

    public function test_user_cannot_delete_another_users_project(): void
    {
        $this->fakeApi('DELETE', 'projects/2', [
            'message' => 'Not Found',
        ], 404);

        $response = $this->delete(route('projects.destroy', 2));

        $response->assertNotFound();
    }
}
