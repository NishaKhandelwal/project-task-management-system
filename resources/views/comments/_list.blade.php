@forelse($comments as $comment)
    <div class="comment-thread">
        @include('comments._item', ['item' => $comment, 'canReply' => ! $comment->deleted])

        @if(count($comment->replies))
            <div class="comment-replies">
                @foreach($comment->replies as $reply)
                    @include('comments._item', ['item' => $reply, 'canReply' => false])
                @endforeach
            </div>
        @endif
    </div>
@empty
    <p class="text-muted">No comments yet. Start the conversation.</p>
@endforelse
