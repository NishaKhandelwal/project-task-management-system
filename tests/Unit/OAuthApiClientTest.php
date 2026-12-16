<?php

namespace Tests\Unit;

use App\Services\OAuthApiClient;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OAuthApiClientTest extends TestCase
{
    private function makeRequest(array $tokens = []): Request
    {
        $session = new Store(
            'test',
            new ArraySessionHandler(120)
        );

        $session->start();

        $request = Request::create('/');
        $request->setLaravelSession($session);

        if ($tokens !== []) {
            $session->put('oauth_tokens', $tokens);
        }

        return $request;
    }

    public function test_it_sends_api_requests_with_the_stored_bearer_token(): void
    {
        Http::fake([
            'http://example-app.test/api/projects' => Http::response([
                'projects' => [],
            ], 200),
        ]);

        $request = $this->makeRequest([
            'access_token' => 'test-access-token',
        ]);

        $response = app(OAuthApiClient::class)->send(
            $request,
            'GET',
            'projects'
        );

        $this->assertSame(200, $response->status());

        Http::assertSent(function (ClientRequest $request) {
            return $request->url() === 'http://example-app.test/api/projects'
                && $request->hasHeader(
                    'Authorization',
                    'Bearer test-access-token'
                );
        });
    }

    public function test_it_refreshes_the_token_and_retries_the_original_request(): void
    {
        Http::fakeSequence()
            ->push(['message' => 'Unauthenticated.'], 401)
            ->push([
                'token_type' => 'Bearer',
                'expires_in' => 300,
                'access_token' => 'new-access-token',
                'refresh_token' => 'new-refresh-token',
                'scope' => 'projects:read',
            ], 200)
            ->push([
                'projects' => [],
            ], 200);

        $request = $this->makeRequest([
            'access_token' => 'old-access-token',
            'refresh_token' => 'old-refresh-token',
        ]);

        $response = app(OAuthApiClient::class)->send(
            $request,
            'GET',
            'projects'
        );

        $this->assertSame(200, $response->status());

        // Confirm that the new tokens were saved in the session.
        $tokens = $request->session()->get('oauth_tokens');

        $this->assertSame(
            'new-access-token',
            $tokens['access_token']
        );

        $this->assertSame(
            'new-refresh-token',
            $tokens['refresh_token']
        );

        // Confirm the original request was retried with the new token.
        Http::assertSent(function (ClientRequest $request) {
            return $request->url() === 'http://example-app.test/api/projects'
                && $request->hasHeader(
                    'Authorization',
                    'Bearer new-access-token'
                );
        });

        // Three requests: original API call, refresh, API retry.
        Http::assertSentCount(3);
    }

    public function test_it_does_not_refresh_when_api_returns_forbidden(): void
    {
        Http::fake([
            'http://example-app.test/api/projects' => Http::response([
                'message' => 'Forbidden.',
            ], 403),
        ]);

        $request = $this->makeRequest([
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
        ]);

        $response = app(OAuthApiClient::class)->send(
            $request,
            'GET',
            'projects'
        );

        $this->assertSame(403, $response->status());

        // Only the original API request should have been made.
        Http::assertSentCount(1);
    }

    public function test_it_rejects_requests_without_an_access_token(): void
    {
        $request = $this->makeRequest();

        $this->expectException(AuthenticationException::class);

        app(OAuthApiClient::class)->send(
            $request,
            'GET',
            'projects'
        );
    }
}
