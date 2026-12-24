<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    // Get the authenticated user's profile
    public function show(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
        ], 200);
    }

    // Update the authenticated user's profile information
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $user,
        ], 200);
    }

    // Change the authenticated user's password
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:api'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        // Revoke all existing access and refresh tokens.
        $user->revokeOAuthTokens();

        return response()->json([
            'message' => 'Password updated successfully.',
        ], 200);
    }
    // Delete the authenticated user's account
    public function destroy(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password:api'],
        ]);

        $user = $request->user();

        $blocked = match (true) {
            \App\Models\Task::where('assignee_id', $user->id)->where('status', '!=', 'Completed')->exists()
                => 'You still have unfinished tasks. Complete them or ask the project owner to reassign them first.',
            $user->projects()->exists() => 'You still own projects. Delete them or ask an admin to change their owner first.',
            $user->role === 'admin' && User::where('role', 'admin')->count() <= 1 => 'The last administrator cannot be deleted.',
            default => null,
        };

        if ($blocked) {
            return response()->json(['message' => $blocked, 'errors' => ['current_password' => [$blocked]]], 422);
        }

        // Revoke all access and refresh tokens before deletion.
        $user->revokeOAuthTokens();

        $user->delete();

        return response()->json([
            'message' => 'Account deleted successfully.',
        ], 200);
    }
}
