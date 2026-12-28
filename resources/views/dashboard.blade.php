
@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

<div class="page-header">
    <div>
        <h1>Dashboard</h1>
        <p>Overview of your projects and tasks.</p>
    </div>

    <div class="dashboard-actions">
        <a href="{{ route('projects.create') }}" class="btn">
            + New Project
        </a>

        <a href="{{ route('tasks.create') }}" class="btn">
            + New Task
        </a>
    </div>
</div>

<div class="stats-grid">

    <div class="card">
        <h2>{{ $totalProjects }}</h2>
        <p>Total Projects</p>
    </div>

    <div class="card">
        <h2>{{ $totalTasks }}</h2>
        <p>Total Tasks</p>
    </div>

    <div class="card">
        <h2>{{ $pendingTasks }}</h2>
        <p>Pending Tasks</p>
    </div>

    <div class="card">
        <h2>{{ $inProgressTasks }}</h2>
        <p>Tasks In Progress</p>
    </div>

    <div class="card">
        <h2>{{ $completedTasks }}</h2>
        <p>Completed Tasks</p>
    </div>

</div>

<div class="recent-section">

    <div class="section-header">
        <h2>Recent Projects</h2>
        <a href="{{ route('projects.index') }}">View All</a>
    </div>

    <div class="recent-grid">
        @forelse($recentProjects as $project)
            <div class="recent-card">
                <h3>
                    <a href="{{ route('projects.show', ['project' => $project->id]) }}">
                        {{ $project->name }}
                    </a>
                </h3>

                <p>{{ $project->description ?? '' }}</p>

                <p>{{ $project->tasks_count ?? 0 }} Tasks</p>

                <div class="actions">
                    <a href="{{ route('projects.show', ['project' => $project->id]) }}"
                       class="btn">View Project</a>
                </div>
            </div>
        @empty
            <div class="empty-state">
                No projects available yet.
            </div>
        @endforelse
    </div>

</div>

<div class="recent-section">

    <div class="section-header">
        <h2>Recent Tasks</h2>
        <a href="{{ route('tasks.index') }}">View All</a>
    </div>

    <div class="recent-grid">
        @forelse($recentTasks as $task)
            <div class="recent-card" data-task-id="{{ $task->id }}">
                <h3>
                    <a href="{{ route('tasks.show', ['task' => $task->id]) }}">
                        {{ $task->title }}
                    </a>
                </h3>

                <p>
                    Project:
                    {{ $task->project->name ?? 'Not assigned' }}
                </p>

                <p>
                    Status:
                    <span class="status">{{ $task->status }}</span>
                </p>

                <div class="actions">
                    <a href="{{ route('tasks.show', ['task' => $task->id]) }}"
                       class="btn">View Task</a>
                </div>
            </div>
        @empty
            <div class="empty-state">
                No tasks available yet.
            </div>
        @endforelse
    </div>

</div>

@endsection
