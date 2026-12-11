<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class OAuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_read_requires_user_read_scope(): void
    {
        $user = User::factory()->create();

        Passport::actingAs($user, ['user:read']);

        $this->getJson('/api/user')
            ->assertOk();
    }

    public function test_user_read_rejects_token_without_required_scope(): void
    {
        $user = User::factory()->create();

        Passport::actingAs($user, ['projects:read']);

        $this->getJson('/api/user')
            ->assertForbidden();
    }

    public function test_project_read_allows_projects_read_scope(): void
    {
        $user = User::factory()->create();

        Passport::actingAs($user, ['projects:read']);

        $this->getJson('/api/projects')
            ->assertOk();
    }

    public function test_project_write_rejects_read_only_token(): void
    {
        $user = User::factory()->create();

        Passport::actingAs($user, ['projects:read']);

        $this->postJson('/api/projects', [])
            ->assertForbidden();
    }

    public function test_task_write_rejects_read_only_token(): void
    {
        $user = User::factory()->create();

        Passport::actingAs($user, ['tasks:read']);

        $this->postJson('/api/tasks', [])
            ->assertForbidden();
    }

    public function test_oauth_callback_rejects_invalid_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession([
                'oauth_state' => 'expected-state',
                'oauth_code_verifier' => 'test-verifier',
            ])
            ->get('/oauth/callback?code=test-code&state=wrong-state')
            ->assertForbidden();
    }

    public function test_oauth_denial_is_handled_after_validating_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession([
                'oauth_state' => 'expected-state',
                'oauth_code_verifier' => 'test-verifier',
            ])
            ->get('/oauth/callback?error=access_denied&state=expected-state')
            ->assertRedirect(route('oauth.start'))
            ->assertSessionHas('error', 'Authorization was denied.');
    }

    public function test_refresh_requires_a_stored_refresh_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/oauth/refresh')
            ->assertRedirect(route('oauth.start'));
    }

    
    public function test_oauth_revoke_revokes_access_and_refresh_tokens(): void
    {
        $user = User::factory()->create();

        $clientId = config('services.oauth_demo.client_id');

        // Create the OAuth client for this isolated test.
        DB::table('oauth_clients')->insert([
            'id' => $clientId,
            'owner_type' => null,
            'owner_id' => null,
            'name' => 'Project Task OAuth Client',
            'secret' => null,
            'provider' => null,
            'redirect_uris' => json_encode([
                'http://example-app.test/oauth/callback',
            ]),
            'grant_types' => json_encode([
                'authorization_code',
                'refresh_token',
            ]),
            'revoked' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tokenId = (string) Str::uuid();
        $refreshTokenId = (string) Str::uuid();

        DB::table('oauth_access_tokens')->insert([
            'id' => $tokenId,
            'user_id' => $user->id,
            'client_id' => $clientId,
            'name' => 'Project Task OAuth Client',
            'scopes' => json_encode(['user:read']),
            'revoked' => false,
            'created_at' => now(),
            'updated_at' => now(),
            'expires_at' => now()->addMinutes(5),
        ]);

        DB::table('oauth_refresh_tokens')->insert([
            'id' => $refreshTokenId,
            'access_token_id' => $tokenId,
            'revoked' => false,
            'expires_at' => now()->addDays(30),
        ]);

        $this->actingAs($user)
            ->withSession([
                'oauth_tokens' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                    'token_id' => $tokenId,
                ],
            ])
            ->post('/oauth/revoke')
            ->assertRedirect(route('dashboard'))
            ->assertSessionMissing('oauth_tokens');

        $this->assertDatabaseHas('oauth_access_tokens', [
            'id' => $tokenId,
            'revoked' => true,
        ]);

        $this->assertDatabaseHas('oauth_refresh_tokens', [
            'id' => $refreshTokenId,
            'revoked' => true,
        ]);
    }

}
