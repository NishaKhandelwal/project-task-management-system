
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
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('projects.index') }}">Projects</a>
            <a href="{{ route('tasks.index') }}">Tasks</a>
            
        </nav>  
    </div>

    <div class="container">
        @yield('content')
    </div>

</body>
</html>
