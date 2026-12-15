@forelse($comments as $comment)
  <div class="comment">
    <div class="avatar">{{ $comment->user?->initials() }}</div>
    <div>
      <b>{{ $comment->user?->displayName() }}</b>
      <p>{{ $comment->body }}</p>
      <small>{{ $comment->created_at->diffForHumans() }}</small>
    </div>
  </div>
@empty
  <p class="form-note">Sé el primero en comentar.</p>
@endforelse
