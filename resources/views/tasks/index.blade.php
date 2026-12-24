@extends('layouts.app')

@section('title', 'Tasks')

@section('content')

    <div class="section-header">
        <div>
            <h1>Tasks</h1>
            <p>View and manage all your tasks.</p>
        </div>

        <button
            type="button"
            class="btn"
            style="background: #2563eb; color: #ffffff; font-weight: 600;"
            data-open-task-modal
        >
            + Add New Task
        </button>
    </div>

    @if(session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    <form
        action="{{ route('tasks.index') }}"
        method="GET"
        class="filter-form"
        data-ajax-list-form
    >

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

            @foreach($filterProjects as $project)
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

        <a
            href="{{ route('tasks.index') }}"
            class="btn"
            data-ajax-clear
        >
            Clear
        </a>

    </form>

    <div id="ajax-feedback" aria-live="polite"></div>

    <div id="ajax-list-container">
        @include('tasks._list')
    </div>
@include('tasks._modal')
@endsection
