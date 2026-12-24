
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>{{ config('app.name', 'Project & Task Management') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-10">

        <a href="/" class="brand">
            <span class="brand-mark">P</span>
            <span>Project & Task Management</span>
        </a>

        <div class="w-full sm:max-w-md mt-8 px-7 py-8 bg-white shadow-md rounded-lg">
            {{ $slot }}
        </div>

    </div>
</body>
</html>
