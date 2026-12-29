@forelse($attachments as $file)
    <div class="actions">
        <a href="{{ route('tasks.attachments.show', [$taskId, $file->id]) }}">{{ $file->original_name }}</a>
        <span class="text-muted">{{ number_format($file->size / 1024) }} KB</span>

        @if($file->user_id === auth()->id())
            <button type="button" data-attachment-delete
                    data-url="{{ route('tasks.attachments.destroy', [$taskId, $file->id]) }}">Delete</button>
        @endif
    </div>
@empty
    <p class="text-muted">No files yet.</p>
@endforelse
