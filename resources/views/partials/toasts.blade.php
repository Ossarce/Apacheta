{{-- Notificaciones: las encola toast() en PHP (app/helpers.php) o showToast() en JS (resources/js/app.js).
     Los errores de validación se muestran como toasts de error, salvo en las vistas que los muestran
     en el propio formulario (@section('inline-errors', 'true'), p. ej. auth). Estilos en scss/layout/_toasts.scss --}}
@php
    $toasts = session('toasts', []);
    if (! View::hasSection('inline-errors')) {
        foreach ($errors->all() as $error) {
            $toasts[] = ['type' => 'error', 'message' => $error];
        }
    }
    session()->forget('toasts');
    $toastIcons = ['success' => 'check_circle', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'];
@endphp

<div class="toast-region" aria-live="polite">
    @foreach ($toasts as $toast)
        @php $type = array_key_exists($toast['type'], $toastIcons) ? $toast['type'] : 'info'; @endphp
        <div class="toast toast--{{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}">
            <span class="material-symbols-rounded toast-icon" aria-hidden="true">{{ $toastIcons[$type] }}</span>
            <p class="toast-message">{{ $toast['message'] }}</p>
            <button type="button" class="toast-close" aria-label="Cerrar notificación">
                <span class="material-symbols-rounded" aria-hidden="true">close</span>
            </button>
        </div>
    @endforeach
</div>
