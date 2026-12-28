<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(auth()->check() && ! View::hasSection('oauth-page'))
        <meta name="new-tasks" content="{{ route('tasks.assignments') }}" data-user="{{ auth()->id() }}">
    @endif
    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

    <div class="site-header">
        <div class="site-header-inner">

            {{-- Application Brand --}}
            <a
                href="{{ auth()->check() && auth()->user()->role === 'admin'
                    ? route('admin.index')
                    : route('dashboard') }}"
                class="brand"
            >
                <span class="brand-mark">P</span>
                <span>Project & Task Management</span>
            </a>

            @unless(View::hasSection('oauth-page'))

                {{-- Main Navigation --}}
                <nav class="primary-nav">
                    @auth

                        {{-- Role-aware Dashboard Navigation --}}
                        @if (auth()->user()->role === 'admin')

                            <a
                                href="{{ route('admin.index') }}"
                                class="nav-link {{ request()->routeIs('admin.index') ? 'active' : '' }}"
                            >
                                Admin Dashboard
                            </a>

                        @else

                            <a
                                href="{{ route('dashboard') }}"
                                class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                            >
                                Dashboard
                            </a>

                        @endif

                        <a
                            href="{{ route('projects.index') }}"
                            class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}"
                        >
                            Projects
                        </a>

                        <a
                            href="{{ route('tasks.index') }}"
                            class="nav-link {{ request()->routeIs('tasks.*') ? 'active' : '' }}"
                        >
                            Tasks
                        </a>

                    @endauth
                </nav>

                {{-- User Actions --}}
                <div class="header-actions">
                    @auth

                        <a href="{{ route('profile.edit') }}" class="user-profile">
                            <span class="user-avatar">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>

                            <span class="user-name">
                                {{ auth()->user()->name }}
                            </span>
                        </a>

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf

                            <button type="submit" class="logout-button">
                                Logout
                            </button>
                        </form>

                    @else

                        <a href="{{ route('login') }}" class="nav-link">
                            Login
                        </a>

                        <a href="{{ route('register') }}" class="login-button">
                            Get Started
                        </a>

                    @endauth
                </div>

            @endunless

        </div>
    </div>

    {{-- Main Page Content --}}
    <main class="{{ View::hasSection('oauth-page') ? 'w-full px-0' : 'container' }}">
        @yield('content')
    </main>

</body>
</html>
