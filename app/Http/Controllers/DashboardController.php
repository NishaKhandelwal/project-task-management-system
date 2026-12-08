<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalProjects = Project::count();

        $totalTasks = Task::count();

        $pendingTasks = Task::where('status', 'Pending')->count();

        $inProgressTasks = Task::where('status', 'In Progress')->count();

        $completedTasks = Task::where('status', 'Completed')->count();

        $recentProjects = Project::withCount('tasks')
            ->latest()
            ->take(5)
            ->get();

        $recentTasks = Task::with('project')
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