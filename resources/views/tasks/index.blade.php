
@extends('layouts.app')

@section('title', 'Tasks')

@section('content')

    {{-- Page Header --}}
    <div class="section-header">
        <div>
            <h1>Tasks</h1>
            <p>View and manage all your tasks.</p>
        </div>

        <a href="{{ route('tasks.create') }}"
        class="btn"
        style="background: #2563eb; color: #ffffff; font-weight: 600;">
            + Add New Task
        </a>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    {{-- Task Count --}}
    <h3>Total Tasks: {{ $tasks->total() }}</h3>

    {{-- Search and Filters --}}
    <form action="{{ route('tasks.index') }}" method="GET" class="filter-form">

        <input
            type="text"
            name="search"
            placeholder="Search tasks..."
            value="{{ request('search') }}"
        >

        <select name="status">
            <option value="">All Statuses</option>

            <option value="Pending" {{ request('status') == 'Pending' ? 'selected' : '' }}>
                Pending
            </option>

            <option value="In Progress" {{ request('status') == 'In Progress' ? 'selected' : '' }}>
                In Progress
            </option>

            <option value="Completed" {{ request('status') == 'Completed' ? 'selected' : '' }}>
                Completed
            </option>
        </select>

        <select name="project_id">
            <option value="">All Projects</option>

            @foreach($projects as $project)
                <option
                    value="{{ $project->id }}"
                    {{ request('project_id') == $project->id ? 'selected' : '' }}
                >
                    {{ $project->name }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="btn">
            Apply Filters
        </button>

        <a href="{{ route('tasks.index') }}" class="btn">
            Clear
        </a>

    </form>

    {{-- Task List --}}
    <div class="recent-grid">

        @forelse($tasks as $task)

            <div class="recent-card">

                {{-- Task Title --}}
                <h3>
                    <a href="{{ route('tasks.show', $task->id) }}">
                        {{ $task->title }}
                    </a>
                </h3>

                {{-- Task Description --}}
                <p>
                    {{ $task->description ?: 'No description provided.' }}
                </p>

                {{-- Project --}}
                <p>
                    <strong>Project:</strong>

                    @if($task->project)
                        <a href="{{ route('projects.show', $task->project->id) }}">
                            {{ $task->project->name }}
                        </a>
                    @else
                        Not assigned
                    @endif
                </p>

                {{-- Status --}}
                <p>
                    <strong>Status:</strong>
                    <span class="status">{{ $task->status }}</span>
                </p>

                {{-- Due Date --}}
                <p>
                    <strong>Due Date:</strong>
                    {{ $task->due_date?->format('d M Y') ?? 'Not set' }}
                </p>

                {{-- Actions --}}
                <div class="actions">

                    <a href="{{ route('tasks.show', $task->id) }}" class="btn">
                        View
                    </a>

                    <a href="{{ route('tasks.edit', $task->id) }}" class="btn">
                        Edit
                    </a>

                    <form
                        action="{{ route('tasks.destroy', $task->id) }}"
                        method="POST"
                        onsubmit="return confirm('Are you sure you want to delete this task?')"
                    >
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="btn">
                            Delete
                        </button>
                    </form>

                </div>

            </div>

        @empty

            <div class="empty-state">
                <h3>No Tasks Found</h3>
                <p>
                    No tasks match your current search or filters.
                </p>
            </div>

        @endforelse

    </div>

    {{-- Pagination --}}
    <div class="pagination">
        {{ $tasks->withQueryString()->links() }}
    </div>

@endsection
