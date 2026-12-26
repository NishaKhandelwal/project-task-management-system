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
        $session = new Store('test', new ArraySessionHandler(120));
        $session->start();

        $request = Request::create('/');
        $request->setLaravelSession($session);

        if ($tokens !== []) {
            $session->put('oauth_tokens', $tokens);
        }

        return $request;
    }

    private function send(Request $request)
    {
        return app(OAuthApiClient::class)->send($request, 'GET', 'projects');
    }

    public function test_it_sends_api_requests_with_the_stored_bearer_token(): void
    {
        Http::fake(['*/api/projects' => Http::response(['projects' => []])]);

        $response = $this->send($this->makeRequest(['access_token' => 'test-access-token']));

        $this->assertSame(200, $response->status());
        Http::assertSent(fn (ClientRequest $r) => $r->hasHeader('Authorization', 'Bearer test-access-token'));
    }

    public function test_it_refreshes_the_token_stores_it_and_retries_once(): void
    {
        // A JWT whose "jti" claim is the new token's database ID.
        $jwt = 'header.'.base64_encode(json_encode(['jti' => 'new-token-id'])).'.signature';

        Http::fakeSequence()
            ->push(['message' => 'Unauthenticated.'], 401)
            ->push(['expires_in' => 300, 'access_token' => $jwt, 'refresh_token' => 'new-refresh-token'])
            ->push(['projects' => []]);

        $request = $this->makeRequest([
            'access_token' => 'old-access-token',
            'refresh_token' => 'old-refresh-token',
            'token_id' => 'old-token-id',
        ]);

        $this->assertSame(200, $this->send($request)->status());

        $tokens = $request->session()->get('oauth_tokens');
        $this->assertSame($jwt, $tokens['access_token']);
        $this->assertSame('new-refresh-token', $tokens['refresh_token']);
        $this->assertSame('new-token-id', $tokens['token_id']);
        Http::assertSentCount(3);
    }

    public function test_it_does_not_refresh_when_api_returns_forbidden(): void
    {
        Http::fake(['*/api/projects' => Http::response(['message' => 'Forbidden.'], 403)]);

        $response = $this->send($this->makeRequest([
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
        ]));

        $this->assertSame(403, $response->status());
        Http::assertSentCount(1);
    }

    public function test_it_rejects_requests_without_an_access_token(): void
    {
        $this->expectException(AuthenticationException::class);

        $this->send($this->makeRequest());
    }
}
