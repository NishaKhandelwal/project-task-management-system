<?php

namespace App\Http\Controllers;

use App\Services\OAuthApiClient;
use Illuminate\Http\Request;
use Illuminate\View\View;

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

        abort_unless($projectsResponse->successful(), $projectsResponse->status());

        $projects = $projectsResponse->object()->projects;

        return view('admin.index', [
            'totalProjects' => $dashboard->total_projects,
            'totalTasks' => $dashboard->total_tasks,
            'pendingTasks' => $dashboard->pending_tasks,
            'inProgressTasks' => $dashboard->in_progress_tasks,
            'completedTasks' => $dashboard->completed_tasks,
            'projects' => $projects,
        ]);
    }
}
