<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\OAuthApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    // Display the user's profile settings
    public function edit(Request $request, OAuthApiClient $apiClient): View
    {
        $response = $apiClient->send($request, 'GET', 'profile');

        abort_unless($response->successful(), $response->status());

        $user = (object) $response->object()->user;

        return view('profile.edit', compact('user'));
    }

    // Update the user's profile information
    public function update(
        ProfileUpdateRequest $request,
        OAuthApiClient $apiClient
    ): RedirectResponse {
        $response = $apiClient->send(
            $request,
            'PUT',
            'profile',
            [],
            $request->validated()
        );

        if ($response->status() === 422) {
            return back()
                ->withErrors($response->json('errors') ?? [])
                ->withInput();
        }

        abort_unless($response->successful(), $response->status());

        return Redirect::route('profile.edit')
            ->with('status', 'profile-updated');
    }

    // Account deletion remains unchanged for now
    public function destroy(
        Request $request,
        OAuthApiClient $apiClient
    ): RedirectResponse {

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'string'],
        ]);

        $response = $apiClient->send(
            $request,
            'DELETE',
            'profile',
            [],
            [
                'current_password' => $request->input('password'),
            ]
        );

        if ($response->status() === 422) {
            $errors = $response->json('errors') ?? [];

            return back()->withErrors([
                'password' => $errors['current_password'][0]
                    ?? 'The password is incorrect.',
            ], 'userDeletion');
        }

        abort_unless($response->successful(), $response->status());

        // Log out the web session after successful API deletion.
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
    public function updatePassword(
        Request $request,
        OAuthApiClient $apiClient
    ): RedirectResponse {
        $response = $apiClient->send(
            $request,
            'PUT',
            'profile/password',
            [],
            $request->only([
                'current_password',
                'password',
                'password_confirmation',
            ])
        );

        if ($response->status() === 422) {
            return back()
                ->withErrors(
                    $response->json('errors') ?? [],
                    'updatePassword'
                )
                ->withInput();
        }

        abort_unless($response->successful(), $response->status());

        // Remove the revoked OAuth credentials from the session.
        $request->session()->forget('oauth_tokens');

        return redirect()->route('oauth.start')
            ->with('success', 'Password updated successfully. Please authorize again.');
    }
}
