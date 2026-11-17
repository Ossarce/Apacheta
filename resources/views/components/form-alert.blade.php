@props(['type' => 'info'])

@php
    $icons = ['success' => 'check_circle', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'];
    $type = array_key_exists($type, $icons) ? $type : 'info';
@endphp

{{-- Mensaje dentro de un formulario (estilos en scss/layout/_forms.scss) --}}
<div {{ $attributes->merge(['class' => "form-alert form-alert--{$type}"]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    <span class="material-symbols-rounded form-alert-icon" aria-hidden="true">{{ $icons[$type] }}</span>
    <p>{{ $slot }}</p>
</div>
