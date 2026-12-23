<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    
    public function updateRole(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['user', 'admin'])],
        ]);

        if ($request->user()->id === $user->id) {
            return response()->json(['message' => 'You cannot change your own role.'], 403);
        }

        $updated = DB::transaction(function () use ($user, $validated) {
            // Lock the admins so two requests cannot remove the last one.
            $admins = User::where('role', 'admin')->lockForUpdate()->pluck('id');

            if ($validated['role'] === 'user' && $admins->contains($user->id) && $admins->count() <= 1) {
                return false;
            }

            $user->update(['role' => $validated['role']]);

            return true;
        });

        return $updated
            ? response()->json(['message' => 'User role updated successfully.'])
            : response()->json(['message' => 'The last administrator cannot be demoted.'], 422);
    }

    public function index(Request $request): JsonResponse
    {
        // Return all users when the endpoint is being used
        // to populate the task-assignee dropdown.
        if ($request->boolean('for_assignment')) {
            $users = User::query()
                ->select(['id', 'name', 'email'])
                ->orderBy('name')
                ->get();

            return response()->json([
                'assignable_users' => $users,
            ]);
        }

        // Keep the existing paginated response for the Admin Dashboard.
        $users = User::query()
            ->select([
                'id',
                'name',
                'email',
                'role',
                'created_at',
            ])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'users' => $users,
        ]);
    }

}
