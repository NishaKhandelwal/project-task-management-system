<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // Start OAuth authorization if tokens are unavailable.
        $tokens = $request->session()->get('oauth_tokens', []);

        if (
            empty($tokens['access_token']) ||
            empty($tokens['refresh_token'])
        ) {
            return redirect()->route('oauth.start');
        }

        // Redirect according to the user's role.
        if ($request->user()->role === 'admin') {
            return redirect()->route('admin.index');
        }

        return redirect()->route('dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Get the OAuth token stored in the current session.
        $tokens = $request->session()->get('oauth_tokens', []);

        $tokenId = $tokens['token_id'] ?? null;

        if ($tokenId && $request->user()) {
            // Find the current user's token for our configured OAuth client.
            $passportToken = $request->user()
                ->tokens()
                ->whereKey($tokenId)
                ->where('client_id', config('services.oauth_demo.client_id'))
                ->first();

            if ($passportToken && ! $passportToken->revoked) {
                // Revoke the associated refresh token.
                $passportToken->refreshToken?->revoke();

                // Revoke the access token.
                $passportToken->revoke();
            }
        }

        // Log out the Laravel web session.
        Auth::guard('web')->logout();

        // Invalidate the session and regenerate the CSRF token.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
