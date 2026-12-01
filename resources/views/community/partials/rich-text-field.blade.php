{{-- Campo de texto enriquecido (Quill). El HTML se copia a un textarea oculto al enviar y el modelo
     lo sanea al guardar (App\Support\HtmlSanitizer). Params: name (con puntos), label, value, hint. --}}
@php
    $parts = explode('.', $name);
    $inputName = array_shift($parts) . implode('', array_map(fn ($part) => "[{$part}]", $parts));
    $id = str_replace('.', '-', $name);
    $message = $errors->first($name);
@endphp

<div class="field rich-text" data-rich-text>
    <label id="{{ $id }}-label" for="{{ $id }}-editor">{{ $label }}</label>
    @isset($hint)
        <p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endisset
    <div class="rich-text-editor" id="{{ $id }}-editor" data-rich-text-editor
        data-labelledby="{{ $id }}-label" @if ($message) data-invalid @endif></div>
    {{-- Sin JS (o si falla Quill) se ve y se usa este textarea --}}
    <textarea id="{{ $id }}" name="{{ $inputName }}" rows="8" data-rich-text-input
        @if ($message) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ old($name, $value) }}</textarea>
    @if ($message)
        <p class="field-error" id="{{ $id }}-error">
            <span class="material-symbols-rounded" aria-hidden="true">error</span>
            {{ $message }}
        </p>
    @endif
</div>

@once
    @push('head')
        {{-- Editor montado por JS: sin copia en la caché de Turbo (al volver atrás se carga de nuevo) --}}
        <meta name="turbo-cache-control" content="no-cache">
    @endpush
@endonce
