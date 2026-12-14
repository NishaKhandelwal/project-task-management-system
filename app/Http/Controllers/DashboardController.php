<?php

namespace App\Http\Controllers;

use App\Services\OAuthApiClient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, OAuthApiClient $apiClient): View
    {
        $response = $apiClient->send(
            $request,
            'GET',
            'dashboard'
        );

        abort_unless($response->successful(), $response->status());

        $data = $response->object();

        $totalProjects = $data->total_projects ?? 0;
        $totalTasks = $data->total_tasks ?? 0;
        $pendingTasks = $data->pending_tasks ?? 0;
        $inProgressTasks = $data->in_progress_tasks ?? 0;
        $completedTasks = $data->completed_tasks ?? 0;

        $recentProjects = collect($data->recent_projects ?? []);
        $recentTasks = collect($data->recent_tasks ?? []);

        return view('dashboard', compact(
            'totalProjects',
            'totalTasks',
            'pendingTasks',
            'inProgressTasks',
            'completedTasks',
            'recentProjects',
            'recentTasks'
        ));
    }
}
