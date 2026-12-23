
@extends('layouts.app')

@section('title', $task->title)

@section('content')

<div class="task-page">

    {{-- Task Header --}}
    <div class="page-header task-page-header">
        <div>
            <h1>{{ $task->title }}</h1>

            @if($task->description)
                <p>{{ $task->description }}</p>
            @else
                <p class="text-muted">No description provided.</p>
            @endif
        </div>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="alert success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Actions --}}
    <div class="actions task-detail-actions">
        <a href="{{ route('tasks.edit', $task->id) }}" class="btn">
            Edit Task
        </a>
        
    

        @if($task->project)
            <a href="{{ route('projects.show', $task->project->id) }}"
               class="btn btn-secondary">
                View Project
            </a>
        @endif

        <a href="{{ route('tasks.index') }}" class="btn btn-secondary">
            Back to Tasks
        </a>

    </div>

    {{-- Task Information --}}
    <div class="card task-details-card">

        <h2>Task Information</h2>

        <div class="task-info-grid">

            {{-- Project --}}
            <div class="task-info-item">
                <label>Project</label>

                <p>
                    @if($task->project)
                        <a href="{{ route('projects.show', $task->project->id) }}">
                            {{ $task->project->name }}
                        </a>
                    @else
                        <span class="text-muted">Not assigned</span>
                    @endif
                </p>
            </div>

            {{-- Status --}}
            <div class="task-info-item">
                <label>Status</label>

                <p>
                    <span class="status-badge">
                        {{ $task->status }}
                    </span>
                </p>
            </div>

            {{-- Due Date --}}
            <div class="task-info-item">
                <label>Due Date</label>

                <p>
                    {{ $task->due_date ? \Carbon\Carbon::parse($task->due_date)->format('d M Y') : 'Not set' }}
                </p>
            </div>

        </div>

        {{-- Timestamps --}}
        <div class="task-metadata">

            <span>
                Created {{ \Carbon\Carbon::parse($task->created_at)->format('d M Y') }}
            </span>

            <span>
                Last updated {{ \Carbon\Carbon::parse($task->updated_at)->format('d M Y') }}
            </span>

        </div>

    </div>
@include('comments._section', ['url' => route('tasks.comments.index', $task->id)])
</div>

@endsection
