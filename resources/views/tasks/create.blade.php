@extends('layouts.app')

@section('title', 'Add Task')

@section('content')

    <h1>Add New Task</h1>

    <form
        action="{{ route('tasks.store') }}"
        method="POST"
    >
        @csrf

        <div class="form-group">
            <label for="project_id">Project</label>

            <select name="project_id" id="project_id" required>
                <option value="">Select a Project</option>

                @foreach($projects as $project)
                    <option
                        value="{{ $project->id }}"
                        {{ old('project_id', $selectedProjectId) == $project->id ? 'selected' : '' }}
                    >
                        {{ $project->name }}
                    </option>
                @endforeach
            </select>

            @error('project_id')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <small class="error-text" data-error-for="project_id"></small>
        </div>

        <div class="form-group">
            <label for="title">Title</label>

            <input
                type="text"
                name="title"
                id="title"
                value="{{ old('title') }}"
                required
                maxlength="255"
            >

            @error('title')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <small class="error-text" data-error-for="title"></small>
        </div>

        <div class="form-group">
            <label for="description">Description</label>

            <textarea
                name="description"
                id="description"
            >{{ old('description') }}</textarea>

            @error('description')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <small class="error-text" data-error-for="description"></small>
        </div>

        <div class="form-group">
            <label for="status">Status</label>

            <select name="status" id="status" required>
                <option value="Pending" {{ old('status', 'Pending') == 'Pending' ? 'selected' : '' }}>
                    Pending
                </option>

                <option value="In Progress" {{ old('status') == 'In Progress' ? 'selected' : '' }}>
                    In Progress
                </option>

                <option value="Completed" {{ old('status') == 'Completed' ? 'selected' : '' }}>
                    Completed
                </option>
            </select>

            @error('status')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <small class="error-text" data-error-for="status"></small>
        </div>

        <div class="form-group">
            <label for="due_date">Due Date</label>

            <input
                type="date"
                name="due_date"
                id="due_date"
                value="{{ old('due_date') }}"
            >

            @error('due_date')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <small class="error-text" data-error-for="due_date"></small>
        </div>

        <div class="form-group">
            <label for="assignee_id">Assign To</label>
            <select name="assignee_id" id="assignee_id">
                <option value="">Unassigned</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" @selected(old('assignee_id', $task->assignee_id ?? null) == $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>

        <x-button type="submit">Save Task</x-button>

    </form>

    <br>

    <a href="{{ route('tasks.index') }}">Back to Tasks</a>

@endsection
