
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

    @php($manages = auth()->user()->role === 'admin' || auth()->id() === ($task->project->user_id ?? null))

    {{-- Actions --}}
    <div class="actions task-detail-actions">
        @if($manages)
            <a href="{{ route('tasks.edit', $task->id) }}" class="btn">Edit Task</a>
        @endif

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

        <p><strong>Assigned To:</strong> {{ $task->assignee->name ?? 'Unassigned' }}</p>

        @if(! $manages && auth()->id() === ($task->assignee_id ?? null))
            <form action="{{ route('tasks.update', $task->id) }}" method="POST" class="actions">
                @csrf
                @method('PUT')
                <select name="status" aria-label="Status" style="width: auto; margin: 0;">
                    @foreach(['Pending', 'In Progress', 'Completed'] as $status)
                        <option @selected($task->status === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <button type="submit">Update Status</button>
            </form>
        @endif

        {{-- Timestamps --}}
        <div class="task-metadata">

            <span>
                Created {{ \Carbon\Carbon::parse($task->created_at)->timezone(config('app.display_timezone'))->format('d M Y') }}
            </span>

            <span>
                Last updated {{ \Carbon\Carbon::parse($task->updated_at)->timezone(config('app.display_timezone'))->format('d M Y') }}
            </span>

        </div>

    </div>
    <div class="card recent-section">
        <h2>Attachments</h2>

        <form action="{{ route('tasks.attachments.store', $task->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required>
            @error('file') <p class="error">{{ $message }}</p> @enderror
            <button type="submit">Upload</button>
        </form>

        @forelse($task->attachments ?? [] as $file)
            <div class="actions">
                <a href="{{ route('tasks.attachments.show', [$task->id, $file->id]) }}">{{ $file->original_name }}</a>
                <span class="text-muted">{{ number_format($file->size / 1024) }} KB</span>

                @if($file->user_id === auth()->id())
                    <form action="{{ route('tasks.attachments.destroy', [$task->id, $file->id]) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Delete</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-muted">No files yet.</p>
        @endforelse
    </div>
    
    {{-- Comments Section --}}
@include('comments._section', ['url' => route('tasks.comments.index', $task->id)])
</div>

@endsection
