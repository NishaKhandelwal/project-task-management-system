@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')

    <div class="page-header">
        <h1>Admin Dashboard</h1>
        <p>Welcome, {{ auth()->user()->name }}!</p>
        <p>System-wide overview of users' projects and tasks.</p>
    </div>

    <div class="dashboard-grid">

        <div class="card">
            <h3>Total Projects</h3>
            <h2>{{ $totalProjects }}</h2>
        </div>

        <div class="card">
            <h3>Total Tasks</h3>
            <h2>{{ $totalTasks }}</h2>
        </div>

        <div class="card">
            <h3>Pending Tasks</h3>
            <h2>{{ $pendingTasks }}</h2>
        </div>

        <div class="card">
            <h3>In Progress Tasks</h3>
            <h2>{{ $inProgressTasks }}</h2>
        </div>

        <div class="card">
            <h3>Completed Tasks</h3>
            <h2>{{ $completedTasks }}</h2>
        </div>

    </div>

    <div class="card">
        <h2>All Projects</h2>
        <p>Projects created by every user in the system.</p>

        @if (count($projects->data) > 0)

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Project Name</th>
                            <th>Description</th>
                            <th>Owner</th>
                            <th>Total Tasks</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($projects->data as $project)
                            <tr>
                                <td>{{ $project->name }}</td>

                                <td>
                                    {{ $project->description ?: 'No description' }}
                                </td>

                                <td>
                                    {{ $project->user->name ?? 'Unknown' }}
                                </td>

                                <td>{{ $project->tasks_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($projects->last_page > 1)
                <div class="pagination">
                    @if ($projects->current_page > 1)
                        <a href="{{ route('admin.index', ['page' => $projects->current_page - 1]) }}">
                            Previous
                        </a>
                    @endif

                    <span>
                        Page {{ $projects->current_page }}
                        of {{ $projects->last_page }}
                    </span>

                    @if ($projects->current_page < $projects->last_page)
                        <a href="{{ route('admin.index', ['page' => $projects->current_page + 1]) }}">
                            Next
                        </a>
                    @endif
                </div>
            @endif

        @else
            <p>No projects have been created yet.</p>
        @endif
    </div>

@endsection
