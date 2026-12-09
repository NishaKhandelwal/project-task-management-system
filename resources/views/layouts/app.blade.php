
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Task Management')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

    <div class="navbar">
        <h1>Task Management System</h1>
        
        <nav>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('projects.index') }}">Projects</a>
                <a href="{{ route('tasks.index') }}">Tasks</a>
                <a href="{{ route('profile.edit') }}">Profile</a>

                <span>Welcome, {{ Auth::user()->name }}</span>

                <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}">Login</a>
                <a href="{{ route('register') }}">Register</a>
            @endauth
        </nav>

    </div>

    <div class="container">
        @yield('content')
    </div>

</body>
</html>
