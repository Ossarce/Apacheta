{{-- Botón de revertir/restaurar/deshacer un registro del historial (moderación). Lo usan activity-item y la bandeja.
     Variables: $activity, $action (URL del POST), $variant ('text' = comment-action | 'button' = botón chico).
     - Edición (o reversión de una edición): abre el diálogo de revertir (partials/revert-dialog) con un checkbox por
       campo y los campos que se editaron después (no se tocan). Sin JS, el botón revierte todo lo posible.
     - Restaurar / deshacer una restauración: diálogo de confirmación (partials/confirm-dialog). --}}
@php
    $variant ??= 'text';
    $buttonClass = $variant === 'button' ? 'button-outline button-small' : 'comment-action';
    $isEdit = $activity->isFieldEdit();
    $undo = $activity->event === 'reverted';
    [$icon, $label] = match (true) {
        $activity->event === 'deleted' => ['restore_from_trash', 'Restaurar'],
        $activity->isRestoreRevert() => ['undo', 'Deshacer restauración'],
        $undo => ['redo', 'Deshacer reversión'],
        default => ['undo', 'Revertir este cambio'],
    };
    $subject = $activity->subjectDescription();
@endphp

@if ($isEdit)
    @php
        $plan = $activity->revertPlan();
    @endphp
    <form method="POST" action="{{ $action }}" class="history-admin">
        @csrf
        <button type="submit" class="{{ $buttonClass }}" data-revert-open
            data-revert-title="{{ $undo ? '¿Deshacer esta reversión?' : '¿Revertir este cambio?' }}"
            data-revert-subject="{{ Str::ucfirst($subject) }}" data-revert-action="{{ $label }}" data-revert-icon="{{ $icon }}">
            <span class="material-symbols-rounded" aria-hidden="true">{{ $icon }}</span>
            {{ $label }}
        </button>
        <template data-revert-template>
            <p class="report-dialog-note">
                {{ $undo ? 'Elige qué campos vuelven a tener el valor que se había revertido.' : 'Elige qué campos vuelven a su valor anterior.' }}
            </p>
            <fieldset class="revert-fields">
                <legend class="sr-only">Campos a revertir</legend>
                @foreach ($plan['fields'] as $field => $change)
                    <label class="revert-field">
                        <input type="checkbox" name="fields[]" value="{{ $field }}" checked data-revert-field>
                        <span class="revert-field-name">{{ $activity->fieldLabel($field) }}</span>
                        <span class="revert-field-change">
                            @if ($activity->isOpaque($field))
                                {{-- Texto largo, foto o coordenadas: no se muestra el valor --}}
                                {{ $change['to'] === null || $change['to'] === '' ? 'Se vacía' : 'Vuelve a la versión anterior' }}
                            @else
                                <del>{{ $activity->displayValue($field, $change['current']) }}</del>
                                <span aria-hidden="true">→</span><span class="sr-only">vuelve a</span>
                                <ins>{{ $activity->displayValue($field, $change['to']) }}</ins>
                            @endif
                        </span>
                    </label>
                @endforeach
            </fieldset>
            @if ($plan['conflicts'])
                <div class="revert-conflicts">
                    <p class="revert-conflicts-title">
                        <span class="material-symbols-rounded" aria-hidden="true">lock</span>
                        No se tocan: se editaron después
                    </p>
                    <ul>
                        @foreach ($plan['conflicts'] as $field => $conflict)
                            <li>
                                <strong>{{ $activity->fieldLabel($field) }}</strong>:
                                @if ($conflict['by'])
                                    lo cambió {{ $conflict['by']->user?->username ?? 'un usuario eliminado' }}
                                    {{ $conflict['by']->created_at->locale('es')->diffForHumans() }}
                                @else
                                    cambió después
                                @endif
                                @unless ($activity->isOpaque($field))
                                    (ahora: {{ $activity->displayValue($field, $conflict['current']) }})
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <p class="report-dialog-note">Queda registrado en el historial y se puede deshacer.</p>
        </template>
    </form>
@else
    <form method="POST" action="{{ $action }}" class="history-admin"
        data-confirm data-confirm-title="{{ $activity->event === 'deleted' ? '¿Restaurar ' . $subject . '?' : '¿Deshacer la restauración?' }}"
        data-confirm-text="{{ $activity->event === 'deleted'
            ? 'Vuelve a verse en el sitio con los datos que tenía.'
            : Str::ucfirst($subject) . ' vuelve a la papelera. Podrás restaurarlo de nuevo.' }} Queda registrado en el historial y se puede deshacer."
        data-confirm-action="{{ $label }}" data-confirm-icon="{{ $icon }}" data-confirm-tone="primary">
        @csrf
        <button type="submit" class="{{ $buttonClass }}">
            <span class="material-symbols-rounded" aria-hidden="true">{{ $icon }}</span>
            {{ $label }}
        </button>
    </form>
@endif

@include('community.partials.revert-dialog')
@include('partials.confirm-dialog')
