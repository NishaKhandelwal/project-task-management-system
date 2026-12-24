<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Admins see statistics for the entire system.
        if ($user->role === 'admin') {
            $projects = Project::query();

            $tasks = Task::query();
        } else {
            // Normal users see statistics for their own projects.
            $projects = $user->projects();

            $tasks = Task::where(function ($query) use ($user) {
                $query->whereHas('project', fn ($q) => $q->where('user_id', $user->id))
                    ->orWhere('assignee_id', $user->id);
            });
        }

        // Project statistics.
        $totalProjects = (clone $projects)->count();

        // Task statistics.
        $totalTasks = (clone $tasks)->count();

        $pendingTasks = (clone $tasks)
            ->where('status', 'Pending')
            ->count();

        $inProgressTasks = (clone $tasks)
            ->where('status', 'In Progress')
            ->count();

        $completedTasks = (clone $tasks)
            ->where('status', 'Completed')
            ->count();

        // Five most recently created projects.
        $recentProjects = (clone $projects)
            ->with(['user:id,name'])
            ->withCount('tasks')
            ->latest()
            ->take(5)
            ->get();

        // Five most recently created tasks.
        $recentTasks = (clone $tasks)
            ->with('project.user:id,name')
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
