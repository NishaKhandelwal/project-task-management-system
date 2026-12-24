<div class="recent-grid">

    @forelse($projects as $project)

        <div class="recent-card">

            <h3>
                <a href="{{ route('projects.show', $project->id) }}">
                    {{ $project->name }}
                </a>
            </h3>

            <p>
                {{ $project->description ?: 'No description provided.' }}
            </p>
            <p>
                <strong>Owner:</strong>
                {{ $project->user->name ?? 'Unknown' }}
            </p>

            <p>
                <strong>Tasks:</strong>
                {{ $project->tasks_count }}
            </p>

            <div class="actions">

                <a href="{{ route('projects.show', $project->id) }}" class="btn">
                    View
                </a>

                @if(auth()->user()->role === 'admin' || auth()->id() === ($project->user_id ?? null))
                <button
                    type="button"
                    class="btn"
                    data-edit-project
                    data-update-url="{{ route('projects.update', $project->id) }}"
                    data-name="{{ $project->name }}"
                    data-description="{{ $project->description }}"
                    data-owner-id="{{ $project->user_id ?? '' }}"
                >
                    Edit
                </button>
                @endif

                @if(auth()->id() === ($project->user_id ?? null))

                <form
                    action="{{ route('projects.destroy', $project->id) }}"
                    method="POST"
                    data-ajax-delete
                    data-confirm="Are you sure you want to delete this project?"
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn">
                        Delete
                    </button>
                </form>
                @endif

            </div>

        </div>

    @empty

        <div class="empty-state">
            <h3>No Projects Found</h3>
            <p>
                No projects match your search.
                Create a new project to get started.
            </p>
        </div>

    @endforelse

</div>

<div class="pagination">
    {{ $projects->withQueryString()->links() }}
</div>
