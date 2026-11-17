{{-- Comentarios con un nivel de respuestas (estilos en scss/layout/_comments.scss).
     Recibe $comments (raíz, con replies.user.profile) y $storeRoute (URL para comentar).
     Clases y data-* que usa el JS: .reply-btn, .show-replies, .reply-form, .reply-container, .show (app.js)
     y .delete-comment-btn, .delete-reply-btn, data-comment-id, data-reply-id, .comment, .reply (initCommentDelete en app.js). --}}
@php
    $avatarUrl = fn ($user) => $user?->profile?->avatar
        ? Storage::disk('s3')->url('summithorns/summithorns/images/profiles/avatars/' . $user->profile->avatar)
        : asset('images/base/avatar-default.png');
    $loginUrl = route('login') . '?redirect=' . urlencode(url()->full());
    $total = $comments->count() + $comments->sum(fn ($comment) => $comment->replies->count());
    // Borrar: el autor o moderación (policy Comment). Al resto le aparece "Reportar" (solo con sesión)
    $canDelete = fn ($comment) => Auth::user()?->can('delete', $comment) ?? false;
    // Error de validación o de límite (bolsa "comments", CommentController) con el texto de vuelta.
    // reply_to dice qué formulario lo envió: vacío = comentario nuevo; si no, la respuesta a ese comentario.
    $commentError = $errors->comments->first('content');
    $failedForm = $commentError ? (old('reply_to') ? 'reply-' . old('reply_to') : 'new') : null;
@endphp

<section class="comments" aria-labelledby="comments-title" data-comments>
    <h2 class="detail-section-title" id="comments-title" tabindex="-1">Comentarios <span class="comments-count" data-comments-count>({{ $total }})</span></h2>

    {{-- Nuevo comentario --}}
    <div class="comment-new">
        @auth
            <form action="{{ $storeRoute }}" method="POST" class="comment-form" id="comment-new-form">
                @csrf
                <label for="comment-new" class="sr-only">Escribe un comentario</label>
                <textarea id="comment-new" name="comment[content]" rows="3" maxlength="150" required
                    placeholder="Comparte tu beta o una pregunta sobre el sector"
                    aria-describedby="comment-new-count{{ $failedForm === 'new' ? ' comment-new-error' : '' }}"
                    @if ($failedForm === 'new') aria-invalid="true" autofocus @endif
                    data-comment-input data-counter="comment-new-count">{{ $failedForm === 'new' ? old('comment.content') : '' }}</textarea>
                @if ($failedForm === 'new')
                    <p class="field-error" id="comment-new-error">
                        <span class="material-symbols-rounded" aria-hidden="true">error</span>
                        {{ $commentError }}
                    </p>
                @endif
                <div class="comment-form-footer">
                    <span class="field-hint" id="comment-new-count">{{ $failedForm === 'new' ? mb_strlen(old('comment.content', '')) : 0 }}/150</span>
                    <button type="submit" class="button-primary">Comentar</button>
                </div>
            </form>
        @else
            <p class="comment-login"><a href="{{ $loginUrl }}">Inicia sesión</a> para comentar.</p>
        @endauth
    </div>

    @if ($comments->isEmpty())
        <p class="comments-empty">Aún no hay comentarios. ¡Sé el primero en compartir tu beta!</p>
    @else
        <ul class="comment-list">
            @foreach ($comments as $comment)
                <li class="comment" id="comment-{{ $comment->id }}">
                    <img class="comment-avatar" src="{{ $avatarUrl($comment->user) }}" alt="" loading="lazy">
                    <div class="comment-content">
                        <div class="comment-head">
                            <p class="comment-meta">
                                @if ($comment->user)
                                    <a class="comment-author" href="{{ route('profile.index', $comment->user->id) }}">{{ $comment->user->username }}</a>
                                @else
                                    <span class="comment-author is-deleted">Usuario eliminado</span>
                                @endif
                                <time datetime="{{ $comment->created_at->toIso8601String() }}" title="{{ $comment->created_at->locale('es')->translatedFormat('j \d\e F, Y H:i') }}">
                                    {{ $comment->created_at->locale('es')->diffForHumans() }}
                                </time>
                            </p>
                            <div class="comment-tools">
                                @if ($canDelete($comment))
                                    {{-- Formulario real: sin JS también borra (DELETE); con JS confirma y borra por fetch --}}
                                    <form class="comment-delete-form" method="POST" action="{{ route('comment.delete', $comment->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="comment-action comment-delete delete-comment-btn" data-comment-id="{{ $comment->id }}"
                                            aria-label="Eliminar comentario" title="Eliminar"
                                            @unless ($comment->isOwnedBy(Auth::id())) data-moderation @endunless>
                                            <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                @endif
                                @unless ($comment->isOwnedBy(Auth::id()))
                                    @include('community.partials.report-button', [
                                        'type' => 'comment', 'id' => $comment->id, 'variant' => 'icon', 'guests' => false,
                                        'subject' => 'Comentario de ' . ($comment->user?->username ?? 'usuario eliminado'),
                                    ])
                                @endunless
                            </div>
                        </div>
                        <p class="comment-text">{{ $comment->comment }}</p>

                        <div class="comment-actions">
                            @php($replyFailed = $failedForm === 'reply-' . $comment->id)
                            <button type="button" class="comment-action reply-btn" data-comment-id="{{ $comment->id }}"
                                aria-expanded="{{ $replyFailed ? 'true' : 'false' }}" aria-controls="reply-form-{{ $comment->id }}">
                                <span class="material-symbols-rounded" aria-hidden="true">reply</span>
                                Responder
                            </button>
                            @if ($comment->replies->isNotEmpty())
                                <button type="button" class="comment-action show-replies" data-comment-id="{{ $comment->id }}"
                                    aria-expanded="false" aria-controls="replies-{{ $comment->id }}">
                                    <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                                    {{ $comment->replies->count() === 1 ? 'Ver 1 respuesta' : 'Ver ' . $comment->replies->count() . ' respuestas' }}
                                </button>
                            @endif
                        </div>

                        @if ($comment->replies->isNotEmpty())
                            <ul class="reply-container" id="replies-{{ $comment->id }}" data-replies-container-id="{{ $comment->id }}">
                                @foreach ($comment->replies as $reply)
                                    <li class="reply" id="comment-{{ $reply->id }}">
                                        <img class="comment-avatar comment-avatar--small" src="{{ $avatarUrl($reply->user) }}" alt="" loading="lazy">
                                        <div class="comment-content">
                                            <div class="comment-head">
                                                <p class="comment-meta">
                                                    @if ($reply->user)
                                                        <a class="comment-author" href="{{ route('profile.index', $reply->user->id) }}">{{ $reply->user->username }}</a>
                                                    @else
                                                        <span class="comment-author is-deleted">Usuario eliminado</span>
                                                    @endif
                                                    <time datetime="{{ $reply->created_at->toIso8601String() }}" title="{{ $reply->created_at->locale('es')->translatedFormat('j \d\e F, Y H:i') }}">
                                                        {{ $reply->created_at->locale('es')->diffForHumans() }}
                                                    </time>
                                                </p>
                                                @auth
                                                    <div class="comment-tools">
                                                        @if ($canDelete($reply))
                                                            <form class="comment-delete-form" method="POST" action="{{ route('comment.delete', $reply->id) }}">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="comment-action comment-delete delete-reply-btn" data-reply-id="{{ $reply->id }}"
                                                                    aria-label="Eliminar respuesta" title="Eliminar"
                                                                    @unless ($reply->isOwnedBy(Auth::id())) data-moderation @endunless>
                                                                    <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                                                </button>
                                                            </form>
                                                        @endif
                                                        @unless ($reply->isOwnedBy(Auth::id()))
                                                            @include('community.partials.report-button', [
                                                                'type' => 'comment', 'id' => $reply->id, 'variant' => 'icon', 'guests' => false,
                                                                'subject' => 'Respuesta de ' . ($reply->user?->username ?? 'usuario eliminado'),
                                                            ])
                                                        @endunless
                                                    </div>
                                                @endauth
                                            </div>
                                            <p class="comment-text">{{ $reply->comment }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        {{-- Abierto si su envío falló (error + texto de vuelta) --}}
                        <div @class(['reply-form', 'show' => $replyFailed]) id="reply-form-{{ $comment->id }}" data-reply-form-id="{{ $comment->id }}">
                            @auth
                                <form action="{{ route('comment.store.reply', ['commentId' => $comment->id]) }}" method="POST" class="comment-form">
                                    @csrf
                                    <input type="hidden" name="reply_to" value="{{ $comment->id }}">
                                    <label for="reply-{{ $comment->id }}" class="sr-only">Responder a {{ $comment->user?->username ?? 'este comentario' }}</label>
                                    <textarea id="reply-{{ $comment->id }}" name="comment[content]" rows="2" maxlength="150" required
                                        aria-describedby="reply-{{ $comment->id }}-count{{ $replyFailed ? ' reply-' . $comment->id . '-error' : '' }}"
                                        @if ($replyFailed) aria-invalid="true" autofocus @endif
                                        data-comment-input data-counter="reply-{{ $comment->id }}-count">{{ $replyFailed ? old('comment.content') : '' }}</textarea>
                                    @if ($replyFailed)
                                        <p class="field-error" id="reply-{{ $comment->id }}-error">
                                            <span class="material-symbols-rounded" aria-hidden="true">error</span>
                                            {{ $commentError }}
                                        </p>
                                    @endif
                                    <div class="comment-form-footer">
                                        <span class="field-hint" id="reply-{{ $comment->id }}-count">{{ $replyFailed ? mb_strlen(old('comment.content', '')) : 0 }}/150</span>
                                        <button type="submit" class="button-primary">Responder</button>
                                    </div>
                                </form>
                            @else
                                <p class="comment-login"><a href="{{ $loginUrl }}">Inicia sesión</a> para responder.</p>
                            @endauth
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

@include('partials.confirm-dialog')
