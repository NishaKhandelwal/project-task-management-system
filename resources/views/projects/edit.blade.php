
@extends('layouts.app')

@section('title', 'Edit Project')

@section('content')

<div class="page-header">
    <h1>Edit Project</h1>
</div>

<div class="card">
    <form
        action="{{ route('projects.update', $project->id) }}"
        method="POST"
        data-ajax-form
    >
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="name">Project Name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $project->name) }}"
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
            >{{ old('description', $project->description) }}</textarea>

            @error('description')
                <small class="error-text">{{ $message }}</small>
            @enderror

            <small class="error-text" data-error-for="description"></small>
        </div>

        <div class="actions">
            <button type="submit" class="btn">
                Update Project
            </button>

            <a
                href="{{ route('projects.show', $project->id) }}"
                class="btn btn-secondary"
            >
                Cancel
            </a>
        </div>
    </form>
</div>

@endsection
