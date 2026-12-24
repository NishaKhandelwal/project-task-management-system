<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
class OAuthController extends Controller
{
    /**
     * Redirect the user to Passport for authorization.
     */
    public function redirect(Request $request)
    {
        $state = Str::random(40);

        // Generate a cryptographically secure PKCE verifier.
        $codeVerifier = rtrim(
            strtr(base64_encode(random_bytes(64)), '+/', '-_'),
            '='
        );

        // Generate the SHA-256 code challenge.
        $codeChallenge = rtrim(
            strtr(
                base64_encode(hash('sha256', $codeVerifier, true)),
                '+/',
                '-_'
            ),
            '='
        );

        // Store values in the server-side session.
        $request->session()->put('oauth_state', $state);
        $request->session()->put('oauth_code_verifier', $codeVerifier);

        $query = http_build_query([
            'client_id' => config('services.oauth_demo.client_id'),
            'redirect_uri' => config('services.oauth_demo.redirect_uri'),
            'response_type' => 'code',
            'scope' => 'user:read user:write projects:read projects:write tasks:read tasks:write users:read users:write',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'consent',
        ]);

        return redirect(
            config('services.oauth_demo.authorize_url') . '?' . $query
        );
    }

    /**
     * Handle Passport's authorization callback.
     */
    public function callback(Request $request)
    {
        // Retrieve and remove the original state.
        $expectedState = $request->session()->pull('oauth_state');

        // Validate state before handling approval or denial.
        if (
            ! is_string($expectedState) ||
            ! $request->filled('state') ||
            ! hash_equals($expectedState, $request->input('state'))
        ) {
            $request->session()->forget('oauth_code_verifier');

            abort(403, 'Invalid OAuth state. Authorization failed.');
        }

        // Handle authorization denial.
        if ($request->filled('error')) {
            $request->session()->forget('oauth_code_verifier');

            return redirect()->route('oauth.start')
                ->with('error', 'Authorization was denied.');
        }

        // Retrieve the original PKCE code verifier.
        $codeVerifier = $request->session()->pull('oauth_code_verifier');

        if (! is_string($codeVerifier) || $codeVerifier === '') {
            abort(403, 'Missing OAuth code verifier. Authorization failed.');
        }

        // Exchange authorization code for access and refresh tokens.
        $response = Http::asForm()
            ->acceptJson()
            ->timeout(10)
            ->post(config('services.oauth_demo.token_url'), [
                'grant_type' => 'authorization_code',
                'client_id' => config('services.oauth_demo.client_id'),
                'redirect_uri' => config('services.oauth_demo.redirect_uri'),
                'code' => $request->input('code'),
                'code_verifier' => $codeVerifier,
            ]);

        if ($response->failed()) {
            Log::error('OAuth token exchange failed.', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return $this->endOAuthSession(
                $request,
                'Unable to obtain OAuth tokens. Please log in and try again.'
            );
        }

        $tokens = $response->json();

        if (
            empty($tokens['access_token']) ||
            empty($tokens['refresh_token'])
        ) {
            return $this->endOAuthSession(
                $request,
                'Passport returned an incomplete token response. Please try again.'
            );
        }

        // Locate the issued Passport token.
        $passportToken = $this->getCurrentOAuthToken($request);

        if (! $passportToken) {
            Log::error('OAuth token was issued but its database record could not be located.');

            return $this->endOAuthSession(
                $request,
                'Unable to complete OAuth authorization. Please try again.'
            );
        }

        // Store tokens on the server side.
        $request->session()->put('oauth_tokens', [
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_id' => $passportToken->id,
            'expires_in' => $tokens['expires_in'] ?? null,
            'created_at' => now()->timestamp,
        ]);

        $request->session()->regenerate();

        // Redirect to the appropriate dashboard after authorization.
    if ($request->user()->role === 'admin') {
        return redirect()->route('admin.index')
            ->with('success', 'OAuth authorization completed successfully.');
    }

    return redirect()->route('dashboard')
        ->with('success', 'OAuth authorization completed successfully.');
    }
    /**
     * Display the OAuth authorization result.
     */
    public function success(Request $request)
    {
        $tokens = $request->session()->get('oauth_tokens');

        if (!is_array($tokens) || empty($tokens['access_token'])) {
            return redirect()->route('oauth.start')
                ->with('error', 'Please authorize the application first.');
        }

        $expiresAt = null;

        if (
            isset($tokens['created_at'], $tokens['expires_in'])
        ) {
            $expiresAt = \Carbon\Carbon::createFromTimestamp($tokens['created_at'] + $tokens['expires_in'], config('app.display_timezone'))
                ->format('d M Y, h:i A');
        }

        return view('oauth.success', [
            'authorizedAt' => \Carbon\Carbon::createFromTimestamp($tokens['created_at'], config('app.display_timezone'))
                ->format('d M Y, h:i A'),
            'expiresAt' => $expiresAt,
            'scopes' => [
                'View and update your account information',
                'View and manage your projects',
                'View and manage your tasks',
            ],
            

        ]);
    }
    public function testApiAccess(Request $request)
    {
        $accessToken = $request->session()->get('oauth_tokens.access_token');

        if (! $accessToken) {
            return redirect()->route('oauth.start')
                ->with('error', 'Please authorize the application first.');
        }

        $userResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(10)
            ->get(config('app.url') . '/api/user');

        $projectsResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(10)
            ->get(config('app.url') . '/api/projects');

        // These POST requests should be rejected by scope middleware.
        // They should not reach the controller or create any records.
        
        return response()->json([
            'user_read' => [
                'status' => $userResponse->status(),
                'expected' => 200,
            ],
            'projects_read' => [
                'status' => $projectsResponse->status(),
                'expected' => 200,
            ],
            'projects_write' => [
                'status' => $projectWriteResponse->status(),
                'expected' => 403,
            ],
            'tasks_write' => [
                'status' => $taskWriteResponse->status(),
                'expected' => 403,
            ],
        ]);
    } 
    public function refresh(Request $request)
    {
        $tokens = $request->session()->get('oauth_tokens');

        if (! is_array($tokens) || empty($tokens['refresh_token'])) {
            return redirect()->route('oauth.start')
                ->with('error', 'No refresh token found. Please authorize again.');
        }

        // Send the refresh-token request to Passport.
        $response = Http::asForm()
            ->acceptJson()
            ->timeout(10)
            ->post(config('services.oauth_demo.token_url'), [
                'grant_type' => 'refresh_token',
                'refresh_token' => $tokens['refresh_token'],
                'client_id' => config('services.oauth_demo.client_id'),
            ]);

        // Handle failed refresh requests.
        if ($response->failed()) {
            Log::warning('OAuth token refresh failed.', [
                'status' => $response->status(),
            ]);

            if (in_array($response->status(), [400, 401])) {
                $request->session()->forget('oauth_tokens');

                return redirect()->route('oauth.start')
                    ->with('error', 'Your refresh token is invalid or expired. Please authorize again.');
            }

            return redirect()->route('oauth.success')
                ->with('error', 'Unable to refresh the access token. Please try again.');
        }

        $newTokens = $response->json();

        if (
            empty($newTokens['access_token']) ||
            empty($newTokens['refresh_token'])
        ) {
            return redirect()->route('oauth.success')
                ->with('error', 'Passport returned an incomplete token response.');
        }

        // Locate the newly issued Passport access-token record.
        $passportToken = $this->getCurrentOAuthToken($request);

        if (! $passportToken) {
            Log::error('Refreshed OAuth token could not be located in the database.');

            return redirect()->route('oauth.success')
                ->with('error', 'Token was refreshed, but its database record could not be located.');
        }

        // Store the new access token and rotated refresh token.
        $request->session()->put('oauth_tokens', [
            'access_token' => $newTokens['access_token'],
            'refresh_token' => $newTokens['refresh_token'],
            'token_id' => $passportToken->id,
            'expires_in' => $newTokens['expires_in'] ?? null,
            'created_at' => now()->timestamp,
        ]);

        return redirect()->route('oauth.success')
            ->with('success', 'Access token refreshed successfully.');
    }

    
/**
 * Find the latest active Passport token for the current user
 * and configured OAuth client.
 */
    private function getCurrentOAuthToken(Request $request)
    {
        $user = $request->user();
        $clientId = config('services.oauth_demo.client_id');

        // Ensure the user is authenticated and the client is configured.
        if (! $user || ! $clientId) {
            return null;
        }

        return $user->tokens()
            ->where('client_id', $clientId)
            ->where('revoked', false)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();
    }


    public function revoke(Request $request): RedirectResponse
    {
        $tokens = $request->session()->get('oauth_tokens', []);

        $tokenId = $tokens['token_id'] ?? null;

        if ($tokenId && $request->user()) {
            $passportToken = $request->user()
                ->tokens()
                ->whereKey($tokenId)
                ->where('client_id', config('services.oauth_demo.client_id'))
                ->first();

            if ($passportToken && ! $passportToken->revoked) {
                $passportToken->refreshToken?->revoke();
                $passportToken->revoke();
            }
        }

        return $this->endOAuthSession(
            $request,
            'OAuth authorization has been revoked. Please log in again to use the application.'
        );
    }
    private function endOAuthSession(
        Request $request,
        string $message
    ): RedirectResponse {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('error', $message);
    }


}
