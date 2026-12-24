<?php

namespace App\Services;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OAuthApiClient
{
    /**
     * Send an authenticated request to the protected API.
     */
    public function send(
        Request $request,
        string $method,
        string $endpoint,
        array $query = [],
        array $data = []
    ): Response {
        $tokens = $request->session()->get('oauth_tokens');

        if (empty($tokens['access_token'])) {
            throw new AuthenticationException(
                'OAuth authentication is required.'
            );
        }

        // Send the original API request.
        $response = $this->sendWithToken(
            $tokens['access_token'],
            $method,
            $endpoint,
            $query,
            $data
        );

        // Do not refresh for permission errors or other responses.
        if ($response->status() !== 401) {
            return $response;
        }

        // Refresh the expired access token.
        $this->refreshAccessToken($request);

        $updatedTokens = $request->session()->get('oauth_tokens');

        // Retry the original request exactly once.
        return $this->sendWithToken(
            $updatedTokens['access_token'],
            $method,
            $endpoint,
            $query,
            $data
        );
    }

    /**
     * Send an API request using the supplied access token.
     */
    private function sendWithToken(
        string $accessToken,
        string $method,
        string $endpoint,
        array $query = [],
        array $data = []
    ): Response {
        $baseUrl = rtrim(config('app.url'), '/') . '/api';

        $url = $baseUrl . '/' . ltrim($endpoint, '/');

        $options = [
            'query' => $query,
        ];

        if ($data !== []) {
            $options['json'] = $data;
        }

        return Http::acceptJson()
            ->withToken($accessToken)
            ->timeout(10)
            ->send(strtoupper($method), $url, $options);
    }

    /**
     * Refresh the access token using the stored refresh token.
     */
    // Passport stores the access token under the JWT's "jti" claim.
    private function tokenId(string $jwt): ?string
    {
        $payload = explode('.', $jwt)[1] ?? '';

        return json_decode(base64_decode(strtr($payload, '-_', '+/')), true)['jti'] ?? null;
    }

    private function refreshAccessToken(Request $request): void
    {
        $tokens = $request->session()->get('oauth_tokens');

        $refreshToken = $tokens['refresh_token'] ?? null;

        if (! $refreshToken) {
            $request->session()->forget('oauth_tokens');

            throw new AuthenticationException(
                'OAuth refresh token is unavailable.'
            );
        }

        $response = Http::asForm()
            ->acceptJson()
            ->timeout(10)
            ->post(config('services.oauth_demo.token_url'), [
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
                'client_id' => config('services.oauth_demo.client_id'),
            ]);

        // The refresh token may have expired or been revoked.
        if (in_array($response->status(), [400, 401], true)) {
            $request->session()->forget('oauth_tokens');

            throw new AuthenticationException(
                'Your OAuth session has expired. Please authorize again.'
            );
        }

        // Preserve the existing session if the server has a temporary error.
        if (! $response->successful()) {
            throw new HttpException(
                502,
                'Unable to refresh the OAuth access token.'
            );
        }

        $newTokens = $response->json();

        if (
            empty($newTokens['access_token']) ||
            empty($newTokens['refresh_token']) ||
            empty($newTokens['expires_in'])
        ) {
            throw new HttpException(
                502,
                'The OAuth server returned an invalid token response.'
            );
        }

        // Store the new access token and rotated refresh token.
        $updatedTokens = array_merge(
            $tokens,
            $newTokens,
            [
                'created_at' => now()->timestamp,
                'token_id' => $this->tokenId($newTokens['access_token']) ?? ($tokens['token_id'] ?? null),
            ]
        );

        $request->session()->put('oauth_tokens', $updatedTokens);
    }
}
