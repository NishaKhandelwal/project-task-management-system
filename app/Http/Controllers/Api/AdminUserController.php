<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    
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
