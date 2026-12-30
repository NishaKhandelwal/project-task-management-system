@forelse($attachments as $file)
    <div class="actions">
        <a href="{{ route('tasks.attachments.show', [$taskId, $file->id]) }}">{{ $file->original_name }}</a>
        <span class="text-muted">{{ number_format($file->size / 1024) }} KB</span>
        @php($extension = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION)))
        @if(in_array($extension, ['pdf', 'jpg', 'jpeg']))
            <button type="button"
                    data-attachment-preview="{{ route('tasks.attachments.show', [$taskId, $file->id, 'preview' => 1]) }}"
                    data-kind="{{ $extension === 'pdf' ? 'pdf' : 'image' }}"
                    data-name="{{ $file->original_name }}">Preview</button>
        @endif
        @if($file->user_id === auth()->id())
            <button type="button" data-attachment-delete
                    data-url="{{ route('tasks.attachments.destroy', [$taskId, $file->id]) }}">Delete</button>
        @endif
    </div>
@empty
    <p class="text-muted">No files yet.</p>
@endforelse
