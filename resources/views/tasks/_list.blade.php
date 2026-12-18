<h3>Total Tasks: {{ $tasks->total() }}</h3>

<div class="recent-grid">

    @forelse($tasks as $task)

        <div class="recent-card">

            <h3>
                <a href="{{ route('tasks.show', $task->id) }}">
                    {{ $task->title }}
                </a>
            </h3>

            <p>
                {{ $task->description ?: 'No description provided.' }}
            </p>

            <p>
                <strong>Project:</strong>

                @if($task->project)
                    <a href="{{ route('projects.show', $task->project->id) }}">
                        {{ $task->project->name }}
                    </a>
                @else
                    Not assigned
                @endif
            </p>

            <p>
                <strong>Status:</strong>
                <span class="status">{{ $task->status }}</span>
            </p>

            <p>
                <strong>Due Date:</strong>
                {{ $task->due_date?->format('d M Y') ?? 'Not set' }}
            </p>

            <div class="actions">

                <a href="{{ route('tasks.show', $task->id) }}" class="btn">
                    View
                </a>

                <a href="{{ route('tasks.edit', $task->id) }}" class="btn">
                    Edit
                </a>

                <form
                    action="{{ route('tasks.destroy', $task->id) }}"
                    method="POST"
                    data-ajax-delete
                    data-confirm="Are you sure you want to delete this task?"
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn">
                        Delete
                    </button>
                </form>

            </div>

        </div>

    @empty

        <div class="empty-state">
            <h3>No Tasks Found</h3>
            <p>No tasks match your current search or filters.</p>
        </div>

    @endforelse

</div>

<div class="pagination">
    {{ $tasks->withQueryString()->links() }}
</div>
