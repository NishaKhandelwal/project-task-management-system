
@extends('layouts.app')

@section('title', 'Projects')

@section('content')

    <div class="section-header">
        <div>
            <h1>Projects</h1>
            <p>Manage all your projects in one place.</p>
        </div>

        <button
            type="button"
            class="btn"
            style="background: #2563eb; color: #ffffff; font-weight: 600;"
            data-open-project-modal
        >
            + Add New Project
        </button>
    </div>

    @if(session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    @if(session('error'))
        <p class="error">{{ session('error') }}</p>
    @endif

    <form
        action="{{ route('projects.index') }}"
        method="GET"
        class="filter-form"
        data-ajax-list-form
    >
        <input
            type="text"
            name="search"
            placeholder="Search projects..."
            value="{{ request('search') }}"
        >

        <button type="submit" class="btn">
            Search
        </button>

        <a
            href="{{ route('projects.index') }}"
            class="btn"
            data-ajax-clear
        >
            Clear
        </a>
    </form>

    <div id="ajax-feedback" aria-live="polite"></div>

    <div id="ajax-list-container">
        @include('projects._list')
    </div>
    @include('projects._modal')

@endsection
