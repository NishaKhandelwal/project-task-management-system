@extends('layouts.app')

@section('title', 'Edit Task')

@section('content')

    <h1>Edit Task</h1>

    <form
        action="{{ route('tasks.update', $task->id) }}"
        method="POST"
    >
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="project_id">Project</label>

            <select name="project_id" id="project_id" required>
                <option value="">Select a Project</option>

                @foreach($projects as $project)
                    <option
                        value="{{ $project->id }}"
                        {{ old('project_id', $task->project_id) == $project->id ? 'selected' : '' }}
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
                value="{{ old('title', $task->title) }}"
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
            >{{ old('description', $task->description) }}</textarea>

            @error('description')
                <p class="text-danger">{{ $message }}</p>
            @enderror

            <small class="error-text" data-error-for="description"></small>
        </div>

        <div class="form-group">
            <label for="status">Status</label>

            <select name="status" id="status" required>
                <option value="Pending" {{ old('status', $task->status) == 'Pending' ? 'selected' : '' }}>
                    Pending
                </option>

                <option value="In Progress" {{ old('status', $task->status) == 'In Progress' ? 'selected' : '' }}>
                    In Progress
                </option>

                <option value="Completed" {{ old('status', $task->status) == 'Completed' ? 'selected' : '' }}>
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
                value="{{ old('due_date', $task->due_date ? $task->due_date->format('Y-m-d') : '') }}"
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

        <button type="submit">Update Task</button>

    </form>

    <br>

    <a href="{{ route('tasks.index') }}">Back to Tasks</a>

@endsection
