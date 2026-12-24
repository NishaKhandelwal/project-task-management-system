<div class="comment">
    <span class="comment-avatar" aria-hidden="true">
        {{ $item->deleted ? '–' : mb_strtoupper(mb_substr($item->author, 0, 1)) }}
    </span>

    <div class="comment-main">
        @if($item->deleted)
            <p class="comment-deleted">Comment deleted</p>
        @else
            @php($time = \Carbon\Carbon::parse($item->created_at)->timezone(config('app.display_timezone')))

            <div class="comment-meta">
                <strong>{{ $item->author }}</strong>
                <time datetime="{{ $item->created_at }}">{{ $time->format('d M Y, g:i A') }}</time>
            </div>

            <p class="comment-body">{{ $item->body }}</p>
        @endif

        <div class="comment-actions">
            @if($canReply)
                <details>
                    <summary>Reply</summary>
                    <form action="{{ $url }}" method="POST" class="comment-form" data-comment-form>
                        @csrf
                        <input type="hidden" name="parent_id" value="{{ $item->id }}">
                        <textarea name="body" rows="2" maxlength="2000" required
                                  aria-label="Reply" placeholder="Write a reply..."></textarea>
                        <p class="error comment-error" data-comment-error></p>
                        <div class="comment-submit"><button type="submit">Reply</button></div>
                    </form>
                </details>
            @endif

            @if($item->can_modify)
                <details>
                    <summary>Edit</summary>
                    <form action="{{ $url }}/{{ $item->id }}" method="POST" class="comment-form" data-comment-form>
                        @csrf
                        @method('PUT')
                        <textarea name="body" rows="2" maxlength="2000" required
                                  aria-label="Edit comment">{{ $item->body }}</textarea>
                        <p class="error comment-error" data-comment-error></p>
                        <div class="comment-submit"><button type="submit">Save</button></div>
                    </form>
                </details>

                <form action="{{ $url }}/{{ $item->id }}" method="POST"
                      data-comment-form data-confirm="Delete this comment?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="comment-link">Delete</button>
                    <span class="error" data-comment-error></span>
                </form>
            @endif
        </div>
    </div>
</div>
