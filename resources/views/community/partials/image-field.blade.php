{{-- Foto con vista previa (initImagePreview en app.js). Params: name (con puntos), label, current (URL actual o null), required,
     hint (opcional: reemplaza la ayuda por defecto), fieldId (opcional: cuando hay varios formularios con el mismo campo
     en la página, p. ej. las fotos del topo; por defecto sale del name). --}}
@php
    $parts = explode('.', $name);
    $inputName = array_shift($parts) . implode('', array_map(fn ($part) => "[{$part}]", $parts));
    $id = $fieldId ?? str_replace('.', '-', $name);
    $message = $errors->first($name);
@endphp

<div class="field image-field" data-image-field>
    <span class="image-field-label" id="{{ $id }}-label">{{ $label }}@if ($required) <span class="sr-only">(obligatoria)</span>@endif</span>
    <div class="image-field-preview">
        <img src="{{ $current ?? '' }}" alt="" data-image-preview @unless ($current) hidden @endunless>
        <span class="image-field-empty material-symbols-rounded" aria-hidden="true" data-image-empty @if ($current) hidden @endif>add_photo_alternate</span>
    </div>
    <input type="file" id="{{ $id }}" name="{{ $inputName }}" class="sr-only" accept="image/png,image/jpeg,image/webp"
        aria-labelledby="{{ $id }}-label" aria-describedby="{{ $id }}-hint{{ $message ? " {$id}-error" : '' }}"
        @if ($required) required @endif data-image-input>
    <label for="{{ $id }}" class="button-outline image-field-button">
        <span class="material-symbols-rounded" aria-hidden="true">photo_camera</span>
        {{ $current ? 'Cambiar foto' : 'Elegir foto' }}
    </label>
    <p class="field-hint" id="{{ $id }}-hint">{{ $hint ?? 'PNG, JPG o WEBP, máx. 5 MB. Se recorta a 4:3.' }}</p>
    @if ($message)
        <p class="field-error" id="{{ $id }}-error">
            <span class="material-symbols-rounded" aria-hidden="true">error</span>
            {{ $message }}
        </p>
    @endif
</div>
