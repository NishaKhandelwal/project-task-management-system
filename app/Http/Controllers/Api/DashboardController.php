<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Retrieve tasks belonging only to the authenticated user's projects.
        $userTasks = Task::whereHas('project', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        });

        // Project statistics.
        $totalProjects = $user->projects()->count();

        // Task statistics.
        $totalTasks = (clone $userTasks)->count();

        $pendingTasks = (clone $userTasks)
            ->where('status', 'Pending')
            ->count();

        $inProgressTasks = (clone $userTasks)
            ->where('status', 'In Progress')
            ->count();

        $completedTasks = (clone $userTasks)
            ->where('status', 'Completed')
            ->count();

        // Five most recently created projects.
        $recentProjects = $user->projects()
            ->withCount('tasks')
            ->latest()
            ->take(5)
            ->get();

        // Five most recently created tasks.
        $recentTasks = (clone $userTasks)
            ->with('project')
            ->latest()
            ->take(5)
            ->get();

        return response()->json([
            'total_projects' => $totalProjects,
            'total_tasks' => $totalTasks,
            'pending_tasks' => $pendingTasks,
            'in_progress_tasks' => $inProgressTasks,
            'completed_tasks' => $completedTasks,
            'recent_projects' => $recentProjects,
            'recent_tasks' => $recentTasks,
        ], 200);
    }
}
