<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        // Fake the API responses used by AdminController.
        Http::fake([
            '*api/dashboard*' => Http::response([
                'total_projects' => 5,
                'total_tasks' => 12,
                'pending_tasks' => 4,
                'in_progress_tasks' => 3,
                'completed_tasks' => 5,
                'recent_projects' => [],
                'recent_tasks' => [],
            ], 200),

            '*api/projects*' => Http::response([
                'projects' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 0,
                ],
            ], 200),
            '*api/admin/users*' => Http::response([
                'users' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 0,
                ],
            ], 200),
        ]);

        $response = $this->actingAs($admin,'web')
            ->withSession([
                'oauth_tokens' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                ],
            ])
            ->get('/admin');

        $response->assertOk()
        ->assertSee('Admin Dashboard')
        ->assertSee('5')
        ->assertSee('12');
    }

    public function test_normal_user_cannot_access_admin_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_admin_dashboard(): void
    {
        $this->get('/admin')
            ->assertRedirect(route('login'));
    }
}
