<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOAuthSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $tokens = $request->session()->get('oauth_tokens', []);

        if (empty($tokens['access_token']) || empty($tokens['refresh_token'])) {
            $request->session()->forget('oauth_tokens');

            return redirect()->route('oauth.start');
        }

        try {
            return $next($request);
        } catch (AuthenticationException $exception) {
            $request->session()->forget('oauth_tokens');

            return redirect()
                ->route('oauth.start')
                ->with('status', 'Your authorization session has expired. Please authorize again.');
        }
    }
}
