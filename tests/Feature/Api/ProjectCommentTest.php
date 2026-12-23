<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ProjectCommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_and_admin_can_discuss_a_project(): void
    {
        $owner = User::factory()->create();
        $project = $owner->projects()->create(['name' => 'P']);
        $url = "/api/projects/{$project->id}/comments";

        Passport::actingAs($owner, ['*']);
        $this->postJson($url, ['body' => 'Hello'])->assertCreated();
        $id = $project->comments()->value('id');
        $this->putJson("{$url}/{$id}", ['body' => 'Edited'])->assertOk();

        Passport::actingAs(User::factory()->create(['role' => 'admin']), ['*']);
        $this->getJson($url)->assertOk()->assertJsonPath('comments.0.body', 'Edited');
        $this->deleteJson("{$url}/{$id}")->assertForbidden();

        Passport::actingAs(User::factory()->create(), ['*']);
        $this->getJson($url)->assertNotFound();
        $this->postJson($url, ['body' => 'No'])->assertNotFound();
    }
}
