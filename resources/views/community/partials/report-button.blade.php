{{-- Botón "Reportar" de cualquier contenido (sector, zona, vía/boulder, comentario, entrada, cambio del historial).
     Variables: $type (alias del morph map), $id, $subject ("Sector: Petorca", lo muestra el diálogo),
     $variant: 'button' (outline chico con texto) | 'icon' (solo ícono, filas y comentarios) | 'text' (acción de texto),
     $guests (default true): si los invitados ven el botón (los lleva a iniciar sesión).
     Estados: invitado → login; sin verificar → verificar correo; ya reportado (pendiente) → deshabilitado;
     moderadores y superusuarios no lo ven (actúan directo). Abre partials/report-dialog (initReportDialog en app.js). --}}
@php
    $viewer = auth()->user();
    $variant ??= 'button';
    $guests ??= true;
    $state = match (true) {
        ! $viewer => $guests ? 'guest' : null,
        $viewer->canModerate() => null,
        $viewer->email_verified_at === null => 'unverified',
        isset(App\Models\Report::pendingKeysForCurrentUser()["{$type}:{$id}"]) => 'reported',
        default => 'ready',
    };
    $classes = $variant === 'button' ? 'button-outline button-small report-button' : 'comment-action report-button';
    $text = $state === 'reported' ? 'Reportado' : 'Reportar';
    $hint = match ($state) {
        'guest' => 'Inicia sesión para reportar un problema',
        'unverified' => 'Verifica tu correo para reportar un problema',
        'reported' => 'Ya lo reportaste: el equipo de moderación lo está revisando',
        default => null,
    };
@endphp

@if ($state)
    @if ($state === 'guest' || $state === 'unverified')
        <a class="{{ $classes }}"
            href="{{ $state === 'guest' ? route('login') . '?redirect=' . urlencode(url()->full()) : route('verification.notice') }}"
            title="{{ $hint }}" @if ($variant === 'icon') aria-label="Reportar {{ $subject }}. {{ $hint }}" @endif>
            <span class="material-symbols-rounded" aria-hidden="true">flag</span>
            @if ($variant !== 'icon') {{ $text }} @endif
        </a>
    @elseif ($state === 'reported')
        <button type="button" class="{{ $classes }} is-reported" disabled title="{{ $hint }}"
            @if ($variant === 'icon') aria-label="{{ $subject }}: ya reportado" @endif>
            <span class="material-symbols-rounded icon-fill" aria-hidden="true">flag</span>
            @if ($variant !== 'icon') {{ $text }} @endif
        </button>
    @else
        <button type="button" class="{{ $classes }}" data-report-url="{{ route('reports.store', ['type' => $type, 'id' => $id]) }}"
            data-report-subject="{{ $subject }}" aria-haspopup="dialog"
            @if ($variant === 'icon') aria-label="Reportar {{ $subject }}" @endif>
            <span class="material-symbols-rounded" aria-hidden="true">flag</span>
            @if ($variant !== 'icon') {{ $text }} @endif
        </button>
        @include('partials.report-dialog')
    @endif
@endif
