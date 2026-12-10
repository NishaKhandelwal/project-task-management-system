<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Retrieve only tasks belonging to the user's projects.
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
