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
                <strong>Tasks:</strong>
                {{ $project->tasks_count }}
            </p>

            <div class="actions">

                <a href="{{ route('projects.show', $project->id) }}" class="btn">
                    View
                </a>

                <a href="{{ route('projects.edit', $project->id) }}" class="btn">
                    Edit
                </a>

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
