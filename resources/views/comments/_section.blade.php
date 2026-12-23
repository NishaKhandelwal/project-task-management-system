<div class="card recent-section comments" data-comments data-url="{{ $url }}">
    <h2>Comments</h2>

    <form action="{{ $url }}" method="POST" class="comment-form" data-comment-form>
        @csrf
        <textarea name="body" rows="2" maxlength="2000" required
                  aria-label="New comment" placeholder="Add a comment..."></textarea>
        <p class="error comment-error" data-comment-error></p>
        <div class="comment-submit"><button type="submit">Comment</button></div>
    </form>

    <div data-comments-list aria-live="polite">Loading comments…</div>
</div>
