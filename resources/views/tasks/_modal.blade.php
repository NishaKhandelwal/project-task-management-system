
<dialog id="task-modal" style="width: min(550px, 90%); border: none; border-radius: 10px; padding: 24px;">

    <div class="section-header">
        <h2 id="task-modal-title">Create Task</h2>

        <button type="button" class="btn" data-close-task-modal>
            Close
        </button>
    </div>

    <form
        id="task-modal-form"
        action="{{ route('tasks.store') }}"
        method="POST"
        data-ajax-form
        data-store-url="{{ route('tasks.store') }}"
    >
        @csrf

        <div class="form-group">
            <label for="modal-task-project">Project</label>

            <select
                name="project_id"
                id="modal-task-project"
                required
            >
                <option value="">Select a Project</option>

                @foreach($projects as $project)
                    <option value="{{ $project->id }}">
                        {{ $project->name }}
                    </option>
                @endforeach
            </select>

            <small class="error-text" data-error-for="project_id"></small>
        </div>

        <div class="form-group">
            <label for="modal-task-title">Title</label>

            <input
                type="text"
                name="title"
                id="modal-task-title"
                maxlength="255"
                required
            >

            <small class="error-text" data-error-for="title"></small>
        </div>

        <div class="form-group">
            <label for="modal-task-description">Description</label>

            <textarea
                name="description"
                id="modal-task-description"
                rows="4"
            ></textarea>

            <small class="error-text" data-error-for="description"></small>
        </div>

        <div class="form-group">
            <label for="modal-task-status">Status</label>

            <select
                name="status"
                id="modal-task-status"
                required
            >
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Completed">Completed</option>
            </select>

            <small class="error-text" data-error-for="status"></small>
        </div>

        <div class="form-group">
            <label for="modal-task-due-date">Due Date</label>

            <input
                type="date"
                name="due_date"
                id="modal-task-due-date"
            >

            <small class="error-text" data-error-for="due_date"></small>
        </div>
        
            <div class="form-group">
                <label for="modal-task-assignee">Assign To</label>

                <select
                    name="assignee_id"
                    id="modal-task-assignee"
                >
                    <option value="">Unassigned</option>

                    @foreach($users as $user)
                        <option value="{{ $user->id }}">
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>

                <small class="error-text" data-error-for="assignee_id"></small>
            </div>
            <div class="form-group" data-attachments>
                <label>Attachment (optional)</label>
                @include('tasks._attachment_input')
                <div data-attachment-list></div>
            </div>
        
        <div class="actions">
            <button type="submit" class="btn" id="task-modal-submit">
                Create Task
            </button>

            <button
                type="button"
                class="btn"
                data-close-task-modal
            >
                Cancel
            </button>
        </div>

    </form>


</dialog>
