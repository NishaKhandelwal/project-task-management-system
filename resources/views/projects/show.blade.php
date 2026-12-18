
@extends('layouts.app')

@section('title', $project->name)

@section('content')
    @php
        $tasks = collect($project->tasks ?? []);
    @endphp

    {{-- Project Header --}}
    <div class="section-header">
        <div>
            <h1>{{ $project->name }}</h1>
            <p>{{ $project->description ?: 'No description provided.' }}</p>
        </div>
    </div>

    {{-- Flash Message --}}
    @if(session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    {{-- Project Actions --}}
    <div class="actions">

        <a href="{{ route('projects.edit', $project->id) }}" class="btn">
            Edit Project
        </a>

        <a href="{{ route('tasks.create', ['project_id' => $project->id]) }}" class="btn">
            + Add Task
        </a>

        <a href="{{ route('projects.index') }}" class="btn">
            Back to Projects
        </a>

    </div>

    

    {{-- Project Overview --}}
    <div class="recent-section">

        <h2>Project Overview</h2>

        <div class="stats-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 15px 0 25px; gap: 12px;">

            <div class="card" style="padding: 12px;">
                <h2>{{ $tasks->count() }}</h2>
                <p>Total Tasks</p>
            </div>

            <div class="card" style="padding: 12px;">
                <h2>{{ $tasks->where('status', 'Pending')->count() }}</h2>
                <p>Pending</p>
            </div>

            <div class="card" style="padding: 12px;">
                <h2>{{ $tasks->where('status', 'In Progress')->count() }}</h2>
                <p>In Progress</p>
            </div>

            <div class="card" style="padding: 12px;">
                <h2>{{ $tasks->where('status', 'Completed')->count() }}</h2>
                <p>Completed</p>
            </div>

        </div>

    </div>



    {{-- Project Tasks --}}
    <div class="recent-section">

        <h2>Project Tasks</h2>

        <div class="recent-grid">

            @forelse($project->tasks as $task)

                <div class="recent-card">

                    {{-- Task Title --}}
                    <h3>
                        <a href="{{ route('tasks.show', $task->id) }}">
                            {{ $task->title }}
                        </a>
                    </h3>

                    {{-- Description --}}
                    <p>
                        {{ $task->description ?: 'No description provided.' }}
                    </p>

                    {{-- Status --}}
                    <p>
                        <strong>Status:</strong>
                        <span class="status">{{ $task->status }}</span>
                    </p>

                    {{-- Due Date --}}
                    <p>
                        <strong>Due Date:</strong>
                        {{ $task->due_date ? \Carbon\Carbon::parse($task->due_date)->format('d M Y') : 'Not set' }}
                    </p>

                    {{-- Task Actions --}}
                    <div class="actions">

                        <a href="{{ route('tasks.show', $task->id) }}" class="btn">
                            View
                        </a>

                        <a href="{{ route('tasks.edit', $task->id) }}" class="btn">
                            Edit
                        </a>

                    </div>

                </div>

            @empty

                <div class="empty-state">
                    <h3>No Tasks Yet</h3>
                    <p>
                        This project doesn't have any tasks.
                        Add a task to get started.
                    </p>
                </div>

            @endforelse

        </div>

    </div>

@endsection
