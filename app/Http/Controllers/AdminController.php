<?php

namespace App\Http\Controllers;

use App\Services\OAuthApiClient;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class AdminController extends Controller
{
    public function index(
        Request $request,
        OAuthApiClient $apiClient
    ): View {
        // Fetch system-wide dashboard statistics.
        $dashboardResponse = $apiClient->send(
            $request,
            'GET',
            'dashboard'
        );

        abort_unless($dashboardResponse->successful(), $dashboardResponse->status());

        $dashboard = $dashboardResponse->object();

        // Fetch all projects visible to the admin.
        $projectsResponse = $apiClient->send(
            $request,
            'GET',
            'projects',
            [
                'page' => $request->query('page', 1),
            ]
        );
        // Fetch all registered users for the admin.
        $usersResponse = $apiClient->send(
            $request,
            'GET',
            'admin/users',
            [
                'page' => $request->query('users_page', 1),
            ]
        );
        abort_unless($usersResponse->successful(), $usersResponse->status());

        $users = $usersResponse->object()->users;

        abort_unless($projectsResponse->successful(), $projectsResponse->status());

        $projects = $projectsResponse->object()->projects;
        $activeTab = $request->query('tab', 'overview');

        if (! in_array($activeTab, ['overview', 'projects', 'users'], true)) {
            $activeTab = 'overview';
        }
        return view('admin.index', [
            'totalProjects' => $dashboard->total_projects,
            'totalTasks' => $dashboard->total_tasks,
            'pendingTasks' => $dashboard->pending_tasks,
            'inProgressTasks' => $dashboard->in_progress_tasks,
            'completedTasks' => $dashboard->completed_tasks,
            'projects' => $projects,
            'users' => $users,
            'activeTab' => $activeTab,
        ]);
    }

    public function updateUserRole(
        Request $request,
        int $user,
        OAuthApiClient $apiClient
    ): RedirectResponse {
        $response = $apiClient->send(
            $request,
            'PATCH',
            "admin/users/{$user}/role",
            [],
            [
                'role' => $request->input('role'),
            ]
        );

        if ($response->status() === 422) {
            return back()
                ->withErrors([
                    'role' => $response->json('message')
                        ?? 'Unable to update the user role.',
                ])
                ->withInput();
        }

        if ($response->status() === 403) {
            abort(403, $response->json('message') ?? 'Unauthorized.');
        }

        if ($response->status() === 404) {
            abort(404);
        }

        abort_unless($response->successful(), $response->status());

        return redirect()
            ->route('admin.index', [
                'page' => $request->input('page', 1),
                'users_page' => $request->input('users_page', 1),
                'tab' => 'users',
            ])
            ->with('status', 'User role updated successfully.');
    }


    public function updateRole(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(['user', 'admin'])],
        ]);

        // Prevent an administrator from changing their own role.
        if ($request->user()->id === $user->id) {
            return response()->json([
                'message' => 'You cannot change your own role.',
            ], 403);
        }

        $updated = DB::transaction(function () use ($user, $validated) {
            // Lock the target user while checking and updating their role.
            $targetUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Do not allow the last administrator to be demoted.
            if (
                $targetUser->role === 'admin' &&
                $validated['role'] === 'user' &&
                User::where('role', 'admin')->count() <= 1
            ) {
                return false;
            }

            $targetUser->update([
                'role' => $validated['role'],
            ]);

            return true;
        });

        if (! $updated) {
            return response()->json([
                'message' => 'The last administrator cannot be demoted.',
            ], 422);
        }

        return response()->json([
            'message' => 'User role updated successfully.',
        ]);
    }
    public function storeProject(
        StoreProjectRequest $request,
        OAuthApiClient $apiClient
    ): RedirectResponse|JsonResponse {

        $response = $apiClient->send(
            $request,
            'POST',
            'projects',
            [],
            $request->validated()
        );

        if ($response->status() === 422) {
            return response()->json([
                'message' => $response->json('message'),
                'errors' => $response->json('errors') ?? [],
            ], 422);
        }

        if ($response->status() === 403) {
            abort(403, $response->json('message') ?? 'Unauthorized.');
        }

        abort_unless($response->successful(), $response->status());

        if ($request->expectsJson()) {
            $request->session()->flash(
                'status',
                'Project created successfully.'
            );

            return response()->json([
                'message' => 'Project created successfully.',
            ]);
        }

        return redirect()
            ->route('admin.index', ['tab' => 'projects'])
            ->with('status', 'Project created successfully.');
    }

}
