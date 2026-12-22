<dialog id="project-modal" style="width: min(500px, 90%); border: none; border-radius: 10px; padding: 24px;">
    <div class="section-header">
        <h2 id="project-modal-title">Create Project</h2>

        <button type="button" class="btn" data-close-project-modal>
            Close
        </button>
    </div>

    <form
        id="project-modal-form"
        action="{{ route('projects.store') }}"
        method="POST"
        data-ajax-form
        data-store-url="{{ route('projects.store') }}"
        data-update-url="{{ route('projects.update', ['project' => '__PROJECT_ID__']) }}"
    >
        @csrf

        <div class="form-group">
            <label for="modal-project-name">Project Name</label>

            <input
                type="text"
                id="modal-project-name"
                name="name"
                maxlength="255"
                required
            >

            <p class="error" data-error-for="name"></p>
        </div>

        <div class="form-group">
            <label for="modal-project-description">Description</label>

            <textarea
                id="modal-project-description"
                name="description"
                rows="4"
            ></textarea>

            <p class="error" data-error-for="description"></p>
        </div>
        @if(auth()->user()->role === 'admin')
            <div class="form-group">
                <label for="modal-project-owner">Assign Owner</label>

                <select
                    name="user_id"
                    id="modal-project-owner"
                    required
                >
                    <option value="">Select a User</option>

                    @foreach($users as $user)
                        <option value="{{ $user->id }}">
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>

                <p class="error" data-error-for="user_id"></p>
            </div>
        @endif

        <div class="actions">
            <button type="submit" class="btn" id="project-modal-submit">
                Save Project
            </button>

            <button
                type="button"
                class="btn"
                data-close-project-modal
            >
                Cancel
            </button>
        </div>
    </form>
</dialog>