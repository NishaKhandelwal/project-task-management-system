@extends('layouts.app')

@section('title', $project->name)

@section('content')
    @php($tasks = collect($project->tasks ?? []))
    @php($manages = auth()->user()->role === 'admin' || auth()->id() === ($project->user_id ?? null))

    <div class="section-header">
        <div>
            <h1>{{ $project->name }}</h1>
            <p>{{ $project->description ?: 'No description provided.' }}</p>
            <p><strong>Owner:</strong> {{ $project->user->name ?? 'Unknown' }}</p>
        </div>
    </div>

    @if(session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    <div class="actions">
        @if(auth()->id() === ($project->user_id ?? null))
            <a href="{{ route('projects.edit', $project->id) }}" class="btn">Edit Project</a>
        @endif
        @if($manages)
            <a href="{{ route('tasks.create', ['project_id' => $project->id]) }}" class="btn">+ Add Task</a>
            <a href="{{ route('projects.index') }}" class="btn">Back to Projects</a>
        @else
            <a href="{{ route('tasks.index') }}" class="btn">Back to Tasks</a>
        @endif
    </div>

    <div class="recent-section">
        <h2>Project Overview</h2>

        <div class="stats-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 15px 0 25px; gap: 12px;">
            @foreach(['Total Tasks' => null, 'Pending' => 'Pending', 'In Progress' => 'In Progress', 'Completed' => 'Completed'] as $label => $status)
                <div class="card" style="padding: 12px;">
                    <h2>{{ $status ? $tasks->where('status', $status)->count() : $tasks->count() }}</h2>
                    <p>{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="recent-section">
        <h2>{{ $manages ? 'Project Tasks' : 'Your Tasks' }}</h2>

        <div class="recent-grid">
            @forelse($tasks as $task)
                <div class="recent-card">
                    <h3><a href="{{ route('tasks.show', $task->id) }}">{{ $task->title }}</a></h3>
                    <p>{{ $task->description ?: 'No description provided.' }}</p>
                    <p><strong>Assigned To:</strong> {{ $task->assignee->name ?? 'Unassigned' }}</p>
                    <p><strong>Status:</strong> <span class="status">{{ $task->status }}</span></p>
                    <p>
                        <strong>Due Date:</strong>
                        {{ $task->due_date ? \Carbon\Carbon::parse($task->due_date)->format('d M Y') : 'Not set' }}
                    </p>

                    <div class="actions">
                        <a href="{{ route('tasks.show', $task->id) }}" class="btn">View</a>
                        @if($manages)
                            <a href="{{ route('tasks.edit', $task->id) }}" class="btn">Edit</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="empty-state">
                    <h3>No Tasks Yet</h3>
                    <p>This project doesn't have any tasks. Add a task to get started.</p>
                </div>
            @endforelse
        </div>
    </div>

    @include('comments._section', ['url' => route('projects.comments.index', $project->id)])
@endsection
