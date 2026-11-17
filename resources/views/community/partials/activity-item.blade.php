{{-- Un registro del historial de cambios (activity_log). Lo usan community/history, el perfil y /admin/actividad.
     Variables: $activity, $showUser (avatar + nombre; en los aportes de un usuario se omite y va un ícono),
     $showSpot (agrega "en {sector}"). Moderación ve revertir/restaurar/deshacer (community/partials/revert-button, que
     trae sus diálogos); el resto (con sesión) puede reportar
     una edición (p. ej. vandalismo) y en la bandeja se revierte directo. Las altas se reportan desde su página. --}}
@php
    $canModerate = Auth::user()?->canModerate();
    $url = $activity->subjectUrl();
    $avatar = $activity->user?->profile?->avatar
        ? Storage::disk('s3')->url('summithorns/summithorns/images/profiles/avatars/' . $activity->user->profile->avatar)
        : asset('images/base/avatar-default.png');
    $eventIcon = ['created' => 'add', 'updated' => 'edit', 'deleted' => 'delete', 'restored' => 'restore_from_trash', 'reverted' => 'undo'][$activity->event] ?? 'history';
@endphp

<li class="history-item history-item--{{ $activity->event }}">
    @if ($showUser)
        <img class="comment-avatar" src="{{ $avatar }}" alt="" loading="lazy">
    @else
        <span class="history-event-icon" aria-hidden="true">
            <span class="material-symbols-rounded">{{ $eventIcon }}</span>
        </span>
    @endif
    <div class="history-body">
        <p class="history-summary">
            @if ($showUser)
                @if ($activity->user)
                    <a class="comment-author" href="{{ route('profile.index', $activity->user->id) }}">{{ $activity->user->username }}</a>
                @else
                    <span class="comment-author is-deleted">Usuario eliminado</span>
                @endif
                {{ $activity->verb() }}
            @else
                {{ Str::ucfirst($activity->verb()) }}
            @endif
            @if ($url)
                <a class="history-subject" href="{{ $url }}">{{ $activity->subjectDescription() }}</a>
            @else
                <span class="history-subject">{{ $activity->subjectDescription() }}</span>
            @endif
            @if ($showSpot && $activity->spot && $activity->subject_type !== 'spot')
                <span class="history-context">en {{ $activity->spot->name }}</span>
            @endif
        </p>
        <p class="history-meta">
            <time datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $activity->created_at->locale('es')->translatedFormat('j \d\e F, Y H:i') }}">
                {{ $activity->created_at->locale('es')->diffForHumans() }}
            </time>
            @if ($activity->isAdminOnly())
                <span class="panel-role">Administración</span>
            @endif
        </p>

        @if (in_array($activity->event, ['updated', 'created']) && $activity->changeSet())
            <details class="history-details">
                <summary>{{ $activity->event === 'updated' ? 'Ver cambios (' . count($activity->changeSet()) . ')' : 'Ver datos' }}</summary>
                <dl>
                    @foreach ($activity->changeSet() as $field => [$old, $new])
                        @continue($activity->event === 'created' && $activity->isOpaque($field) && ! in_array($field, ['description', 'details']))
                        <div>
                            <dt>{{ $activity->fieldLabel($field) }}</dt>
                            <dd>
                                @if ($activity->isOpaque($field))
                                    {{ $activity->event === 'created' ? 'agregada' : 'modificada' }}
                                @elseif ($activity->event === 'updated')
                                    <del>{{ $activity->displayValue($field, $old) }}</del>
                                    <span aria-hidden="true">→</span><span class="sr-only">cambió a</span>
                                    <ins>{{ $activity->displayValue($field, $new) }}</ins>
                                @else
                                    {{ $activity->displayValue($field, $new) }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </details>
        @endif

        @if ($canModerate && $activity->isRevertible())
            @include('community.partials.revert-button', ['action' => route('activity.revert', $activity->id), 'variant' => 'text'])
        @elseif (! $activity->isAdminOnly() && $activity->event === 'updated' && $activity->subject && ! $activity->subject->trashed())
            <div class="history-admin">
                @include('community.partials.report-button', [
                    'type' => 'activity', 'id' => $activity->id, 'variant' => 'text', 'guests' => false,
                    'subject' => 'Cambio: ' . Str::ucfirst($activity->verb()) . ' ' . $activity->subjectDescription(),
                ])
            </div>
        @endif
    </div>
</li>
