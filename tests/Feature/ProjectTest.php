<?php
namespace Tests\Feature;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
class ProjectTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_projects_page_loads_successfully(): void
    {
        $response = $this->get(route('projects.index'));

        $response->assertStatus(200);
    }

    public function test_create_project_page_loads_successfully(): void
    {
        $response = $this->get(route('projects.create'));

        $response->assertStatus(200);
    }

    public function test_project_can_be_created(): void
    {
        $response = $this->post(route('projects.store'), [
            'name' => 'Website Development',
            'description' => 'Developing a company website',
        ]);

        $this->assertDatabaseHas('projects', [
            'name' => 'Website Development',
        ]);

        $project = Project::where('name', 'Website Development')->first();

        $response->assertRedirect(route('projects.index'));
    }

    public function test_project_name_is_required(): void
    {
        $response = $this->post(route('projects.store'), [
            'name' => '',
            'description' => 'Some description',
        ]);

        $response->assertSessionHasErrors('name');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_project_details_page_loads_successfully(): void
    {
        $project = Project::create([
            'name' => 'Test Project',
            'description' => 'Test description',
        ]);

        $response = $this->get(route('projects.show', $project));

        $response->assertStatus(200);
    }

    public function test_project_can_be_updated(): void
    {
        $project = Project::create([
            'name' => 'Old Project Name',
            'description' => 'Old description',
        ]);

        $response = $this->put(route('projects.update', $project), [
            'name' => 'Updated Project Name',
            'description' => 'Updated description',
        ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated Project Name',
        ]);

        $response->assertRedirect(route('projects.show', $project));
    }

    public function test_project_can_be_deleted_when_it_has_no_tasks(): void
    {
        $project = Project::create([
            'name' => 'Project to Delete',
            'description' => 'Temporary project',
        ]);

        $response = $this->delete(route('projects.destroy', $project));

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);

        $response->assertRedirect(route('projects.index'));
    }

    public function test_project_cannot_be_deleted_when_it_has_tasks(): void
    {
        $project = Project::create([
            'name' => 'Project With Tasks',
            'description' => 'Project description',
        ]);

        Task::create([
            'title' => 'Sample Task',
            'description' => 'Task description',
            'status' => 'Pending',
            'project_id' => $project->id,
        ]);

        $response = $this->delete(route('projects.destroy', $project));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);

        $response->assertSessionHas('error');
    }
}
