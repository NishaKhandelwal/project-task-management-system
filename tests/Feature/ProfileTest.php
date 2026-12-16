<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'example-app.test/api/profile' => Http::response([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                ],
            ], 200),
        ]);

        $response = $this
            ->actingAs($user, 'web')
            ->withSession([
                'oauth_tokens' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                ],
            ])
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'example-app.test/api/profile' => Http::response([
                'message' => 'Profile updated successfully.',
                'user' => [
                    'id' => $user->id,
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                    'email_verified_at' => null,
                ],
            ], 200),
        ]);

        $response = $this
            ->actingAs($user, 'web')
            ->withSession([
                'oauth_tokens' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                ],
            ])
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        Http::assertSent(function ($request) {
            return $request->method() === 'PUT'
                && str_ends_with($request->url(), '/api/profile')
                && $request['name'] === 'Test User'
                && $request['email'] === 'test@example.com';
        });
    }
    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'email_verified_at' => now(),
        ]);

        Http::fake([
            'example-app.test/api/profile' => Http::response([
                'message' => 'Profile updated successfully.',
                'user' => [
                    'id' => $user->id,
                    'name' => 'Updated Name',
                    'email' => 'test@example.com',
                    'email_verified_at' => $user->email_verified_at,
                ],
            ], 200),
        ]);

        $response = $this
            ->actingAs($user, 'web')
            ->withSession([
                'oauth_tokens' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                ],
            ])
            ->patch('/profile', [
                'name' => 'Updated Name',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        Http::assertSent(function ($request) {
            return $request->method() === 'PUT'
                && str_ends_with($request->url(), '/api/profile')
                && $request['email'] === 'test@example.com';
        });
    }
    

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'example-app.test/api/profile' => Http::response([
                'message' => 'Account deleted successfully.',
            ], 200),
        ]);

        $response = $this
            ->actingAs($user, 'web')
            ->withSession([
                'oauth_tokens' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                ],
            ])
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();

        Http::assertSent(function ($request) {
            return $request->method() === 'DELETE'
                && str_ends_with($request->url(), '/api/profile')
                && $request['current_password'] === 'password';
        });
    }
    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'example-app.test/api/profile' => Http::response([
                'message' => 'The current password is incorrect.',
                'errors' => [
                    'current_password' => [
                        'The current password is incorrect.',
                    ],
                ],
            ], 422),
        ]);

        $response = $this
            ->from('/profile')
            ->actingAs($user, 'web')
            ->withSession([
                'oauth_tokens' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                ],
            ])
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertAuthenticatedAs($user, 'web');
    }
}
