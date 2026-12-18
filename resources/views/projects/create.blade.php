@extends('layouts.app')

@section('title', 'Create Project')

@section('content')

<div class="page-header">
    <h1>Create New Project</h1>
</div>

<div class="card">
    <form
        action="{{ route('projects.store') }}"
        method="POST"
        data-ajax-form
    >
        @csrf

        <div class="form-group">
            <label for="name">Project Name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name') }}"
                required
                maxlength="255"
            >

            @error('name')
                <small class="error-text">{{ $message }}</small>
            @enderror

            <small class="error-text" data-error-for="name"></small>
        </div>

        <div class="form-group">
            <label for="description">Description</label>

            <textarea
                id="description"
                name="description"
                rows="4"
            >{{ old('description') }}</textarea>

            @error('description')
                <small class="error-text">{{ $message }}</small>
            @enderror

            <small class="error-text" data-error-for="description"></small>
        </div>

        <div class="actions">
            <button type="submit" class="btn">
                Create Project
            </button>

            <a href="{{ route('projects.index') }}" class="btn btn-secondary">
                Cancel
            </a>
        </div>
    </form>
</div>

@endsection
