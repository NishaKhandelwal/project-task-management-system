
@extends('layouts.app')

@section('title', 'Projects')

@section('content')

    {{-- Page Header --}}
    <div class="section-header">
        <div>
            <h1>Projects</h1>
            <p>Manage all your projects in one place.</p>
        </div>

        <a href="{{ route('projects.create') }}"
            class="btn"
            style="background: #2563eb; color: #ffffff; font-weight: 600;">
                + Add New Project
        </a>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    @if(session('error'))
        <p class="error">{{ session('error') }}</p>
    @endif

    {{-- Search --}}
    <form action="{{ route('projects.index') }}" method="GET" class="filter-form">

        <input
            type="text"
            name="search"
            placeholder="Search projects..."
            value="{{ request('search') }}"
        >

        <button type="submit" class="btn">
            Search
        </button>

        <a href="{{ route('projects.index') }}" class="btn">
            Clear
        </a>

    </form>

    {{-- Project List --}}
    <div class="recent-grid">

        @forelse($projects as $project)

            <div class="recent-card">

                {{-- Project Name --}}
                <h3>
                    <a href="{{ route('projects.show', $project->id) }}">
                        {{ $project->name }}
                    </a>
                </h3>

                {{-- Description --}}
                <p>
                    {{ $project->description ?: 'No description provided.' }}
                </p>

                {{-- Task Count --}}
                <p>
                    <strong>Tasks:</strong>
                    {{ $project->tasks_count }}
                </p>

                {{-- Actions --}}
                <div class="actions">

                    <a href="{{ route('projects.show', $project->id) }}" class="btn">
                        View
                    </a>

                    <a href="{{ route('projects.edit', $project->id) }}" class="btn">
                        Edit
                    </a>

                    <form
                        action="{{ route('projects.destroy', $project->id) }}"
                        method="POST"
                        onsubmit="return confirm('Are you sure you want to delete this project?')"
                    >
                        @csrf
                        @method('DELETE')

                        <button type="submit">
                            Delete
                        </button>
                    </form>

                </div>

            </div>

        @empty

            <div class="empty-state">
                <h3>No Projects Found</h3>
                <p>
                    No projects match your search.
                    Create a new project to get started.
                </p>
            </div>

        @endforelse

    </div>

    {{-- Pagination --}}
    <div class="pagination">
        {{ $projects->withQueryString()->links() }}
    </div>

@endsection
