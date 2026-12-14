
@extends('layouts.app')

@section('title', 'Add Task')

@section('content')

    <h1>Add New Task</h1>

    @if($errors->any())
        @foreach($errors->all() as $error)
            <p class="error">{{ $error }}</p>
        @endforeach
    @endif

    <form action="{{ route('tasks.store') }}" method="POST">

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
            <small class="error-text">{{ $message }}</small>
        @enderror
    </div>

        <label>Title</label>
        <input type="text" name="title" value="{{ old('title') }}">

        <label>Description</label>
        <textarea name="description">{{ old('description') }}</textarea>

        <label>Status</label>
        <select name="status">
            <option value="Pending" {{ old('status', 'Pending') == 'Pending' ? 'selected' : '' }}>Pending</option>
            <option value="In Progress" {{ old('status', 'In Progress') == 'In Progress' ? 'selected' : '' }}>In Progress</option>
            <option value="Completed" {{ old('status', 'Completed') == 'Completed' ? 'selected' : '' }}>Completed</option>
        </select>

        <label>Due Date</label>
        <input type="date" name="due_date" value="{{ old('due_date') }}">

        <x-button type="submit">Save Task</x-button>

    </form>

    <br>

    <a href="{{ route('tasks.index') }}">Back to Dashboard</a>

@endsection
