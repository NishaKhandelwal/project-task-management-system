@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')

    @php($usersTab = $activeTab === 'users')

    <div class="admin-dashboard">

        {{-- Dashboard Header --}}
        <div class="admin-dashboard-header">
            <div class="admin-header-content">

                <h1>Admin Dashboard</h1>

                <p class="admin-welcome">
                    Welcome back, {{ auth()->user()->name }}!
                </p>

                <p class="admin-description">
                    Monitor system activity, manage projects and oversee registered users.
                </p>
            </div>

        </div>

        {{-- Status Messages --}}
        @if (session('status'))
            <div class="success">
                {{ session('status') }}
            </div>
        @endif

        @error('role')
            <p class="error">{{ $message }}</p>
        @enderror

        {{-- System-wide Overview --}}
        <section class="admin-overview">

            <div class="admin-section-heading">
                <div>
                    <span class="admin-section-label">AT A GLANCE</span>
                    <h2>System Overview</h2>
                    <p>Key statistics across all users, projects and tasks.</p>
                </div>
            </div>

            <div class="admin-stats-grid">

                <div class="admin-stat-card">
                    <div class="admin-stat-top">
                        <span class="admin-stat-label">Total Projects</span>
                        
                    </div>
                    <h3>{{ $totalProjects }}</h3>
                    <p>Projects in the system</p>
                </div>

                <div class="admin-stat-card">
                    <div class="admin-stat-top">
                        <span class="admin-stat-label">Total Tasks</span>
                        
                    </div>
                    <h3>{{ $totalTasks }}</h3>
                    <p>Tasks across all projects</p>
                </div>

                <div class="admin-stat-card admin-stat-pending">
                    <div class="admin-stat-top">
                        <span class="admin-stat-label">Pending Tasks</span>
                        
                    </div>
                    <h3>{{ $pendingTasks }}</h3>
                    <p>Tasks awaiting completion</p>
                </div>

                <div class="admin-stat-card admin-stat-progress">
                    <div class="admin-stat-top">
                        <span class="admin-stat-label">In Progress</span>
                        
                    </div>
                    <h3>{{ $inProgressTasks }}</h3>
                    <p>Tasks currently underway</p>
                </div>

                <div class="admin-stat-card admin-stat-completed">
                    <div class="admin-stat-top">
                        <span class="admin-stat-label">Completed Tasks</span>
                        
                    </div>
                    <h3>{{ $completedTasks }}</h3>
                    <p>Successfully completed tasks</p>
                </div>

            </div>
        </section>

        {{-- Admin Dashboard Tabs --}}
        <div class="admin-tabs" data-admin-tabs>

            <div class="admin-tabs-header">
                <div>
                    <span class="admin-section-label">MANAGE YOUR SYSTEM</span>
                    <h2>Administration</h2>
                    <p>Manage projects and registered users.</p>
                </div>
            </div>

            <div class="admin-tab-navigation"
                 role="tablist"
                 aria-label="Admin Dashboard sections">

                <button
                    type="button"
                    class="admin-tab-button {{ $usersTab ? '' : 'active' }}"
                    data-admin-tab="projects"
                    role="tab"
                    aria-selected="{{ $usersTab ? 'false' : 'true' }}"
                    aria-controls="admin-projects"
                    id="tab-projects"
                >
                    All Projects
                    <span class="admin-tab-count">{{ $projects->total ?? count($projects->data) }}</span>
                </button>

                <button
                    type="button"
                    class="admin-tab-button {{ $usersTab ? 'active' : '' }}"
                    data-admin-tab="users"
                    role="tab"
                    aria-selected="{{ $usersTab ? 'true' : 'false' }}"
                    aria-controls="admin-users"
                    id="tab-users"
                    tabindex="{{ $usersTab ? '0' : '-1' }}"
                >
                    User Management
                    <span class="admin-tab-count">{{ $users->total ?? count($users->data) }}</span>
                </button>

            </div>

            {{-- All Projects Panel --}}
            <section
                class="admin-tab-panel"
                id="admin-projects"
                data-admin-panel="projects"
                @if($usersTab) hidden @endif
                role="tabpanel"
                aria-labelledby="tab-projects"
            >
            <div class="admin-panel-heading">
                <div>
                    <h2>All Projects</h2>
                    <p>View projects created by every user in the system.</p>
                </div>
            </div>

                <div class="recent-grid">

                    @forelse ($projects->data as $project)

                        <div class="recent-card">

                            <h3><a href="{{ route('projects.show', $project->id) }}">{{ $project->name }}</a></h3>

                            <p>
                                {{ $project->description ?: 'No description provided.' }}
                            </p>

                            <p>
                                <strong>Owner:</strong>
                                {{ $project->user->name ?? 'Unknown' }}
                            </p>

                            <p>
                                <strong>Total Tasks:</strong>
                                {{ $project->tasks_count }}
                            </p>

                        </div>

                    @empty

                        <div class="empty-state">
                            <h3>No Projects Found</h3>
                            <p>No projects have been created yet.</p>
                        </div>

                    @endforelse

                </div>

                {{-- Project Pagination --}}
                @if ($projects->last_page > 1)

                    <div class="pagination">
                        <div class="actions">

                            @if ($projects->current_page > 1)
                                <a
                                    href="{{ route('admin.index', [
                                        'page' => $projects->current_page - 1,
                                        'users_page' => $users->current_page,
                                        'tab' => 'projects',
                                    ]) }}"
                                    class="btn"
                                >
                                    Previous
                                </a>
                            @endif

                            <span>
                                Page {{ $projects->current_page }}
                                of {{ $projects->last_page }}
                            </span>

                            @if ($projects->current_page < $projects->last_page)
                                <a
                                    href="{{ route('admin.index', [
                                        'page' => $projects->current_page + 1,
                                        'users_page' => $users->current_page,
                                        'tab' => 'projects',
                                    ]) }}"
                                    class="btn"
                                >
                                    Next
                                </a>
                            @endif

                        </div>
                    </div>

                @endif

            </section>

            {{-- User Management Panel --}}
            <section
                class="admin-tab-panel"
                id="admin-users"
                data-admin-panel="users"
                role="tabpanel"
                aria-labelledby="tab-users"
                @if(! $usersTab) hidden @endif
            >

                <div class="admin-panel-heading">
                    <div>
                        <h2>User Management</h2>
                        <p>View registered users and manage their roles.</p>
                    </div>
                </div>

                <div class="recent-grid">

                    @forelse ($users->data as $user)

                        <div class="recent-card">

                            <h3>{{ $user->name }}</h3>

                            <p>
                                <strong>Email:</strong>
                                {{ $user->email }}
                            </p>

                            <p>
                                <strong>Current Role:</strong>
                                {{ ucfirst($user->role) }}
                            </p>

                            <p>
                                <strong>Registered On:</strong>
                                {{ \Carbon\Carbon::parse($user->created_at)->timezone(config('app.display_timezone'))->format('d M Y') }}
                            </p>

                            @if (auth()->id() === $user->id)

                                <p class="admin-current-account">
                                    <strong>Current account</strong>
                                </p>

                            @else

                                <form
                                    method="POST"
                                    action="{{ route('admin.users.role.update', $user->id) }}"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <input
                                        type="hidden"
                                        name="page"
                                        value="{{ $projects->current_page }}"
                                    >

                                    <input
                                        type="hidden"
                                        name="users_page"
                                        value="{{ $users->current_page }}"
                                    >

                                    <input
                                        type="hidden"
                                        name="tab"
                                        value="users"
                                    >

                                    <label for="role-{{ $user->id }}">
                                        Change User Role
                                    </label>

                                    <select
                                        name="role"
                                        id="role-{{ $user->id }}"
                                    >
                                        <option
                                            value="user"
                                            @selected($user->role === 'user')
                                        >
                                            User
                                        </option>

                                        <option
                                            value="admin"
                                            @selected($user->role === 'admin')
                                        >
                                            Admin
                                        </option>
                                    </select>

                                    <div class="actions">
                                        <button type="submit">
                                            Update Role
                                        </button>
                                    </div>

                                </form>

                            @endif

                        </div>

                    @empty

                        <div class="empty-state">
                            <h3>No Users Found</h3>
                            <p>No registered users are available.</p>
                        </div>

                    @endforelse

                </div>

                {{-- User Pagination --}}
                @if ($users->last_page > 1)

                    <div class="pagination">
                        <div class="actions">

                            @if ($users->current_page > 1)
                                <a
                                    href="{{ route('admin.index', [
                                        'page' => $projects->current_page,
                                        'users_page' => $users->current_page - 1,
                                        'tab' => 'users',
                                    ]) }}"
                                    class="btn"
                                >
                                    Previous
                                </a>
                            @endif

                            <span>
                                Page {{ $users->current_page }}
                                of {{ $users->last_page }}
                            </span>

                            @if ($users->current_page < $users->last_page)
                                <a
                                    href="{{ route('admin.index', [
                                        'page' => $projects->current_page,
                                        'users_page' => $users->current_page + 1,
                                        'tab' => 'users',
                                    ]) }}"
                                    class="btn"
                                >
                                    Next
                                </a>
                            @endif

                        </div>
                    </div>

                @endif

            </section>

        </div>

    </div>

@endsection
