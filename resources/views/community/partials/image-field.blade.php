{{-- Foto con vista previa (initImagePreview en app.js). Params: name (con puntos), label, current (URL actual o null), required,
     hint (opcional: reemplaza la ayuda por defecto), fieldId (opcional: cuando hay varios formularios con el mismo campo
     en la página, p. ej. las fotos del topo; por defecto sale del name), maxMb (opcional: límite del servidor, 5 por defecto),
     minWidth (opcional: ancho bajo el cual se avisa que se verá borrosa, 1600 por defecto; no la rechaza).
     Con JS, la foto se achica en el navegador antes de subirla (resources/js/images/downscale.js). --}}
@php
    $parts = explode('.', $name);
    $inputName = array_shift($parts) . implode('', array_map(fn ($part) => "[{$part}]", $parts));
    $id = $fieldId ?? str_replace('.', '-', $name);
    $message = $errors->first($name);
    $maxMb ??= 5;
    $minWidth ??= 1600;
@endphp

<div class="field image-field" data-image-field>
    <span class="image-field-label" id="{{ $id }}-label">{{ $label }}@if ($required) <span class="sr-only">(obligatoria)</span>@endif</span>
    <div class="image-field-preview">
        <img src="{{ $current ?? '' }}" alt="" data-image-preview @unless ($current) hidden @endunless>
        <span class="image-field-empty material-symbols-rounded" aria-hidden="true" data-image-empty @if ($current) hidden @endif>add_photo_alternate</span>
    </div>
    <input type="file" id="{{ $id }}" name="{{ $inputName }}" class="sr-only" accept="image/png,image/jpeg,image/webp"
        aria-labelledby="{{ $id }}-label" aria-describedby="{{ $id }}-hint{{ $message ? " {$id}-error" : '' }}"
        @if ($required) required @endif data-image-input data-max-bytes="{{ $maxMb * 1024 * 1024 }}"
        data-recommended-width="{{ $minWidth }}">
    <label for="{{ $id }}" class="button-outline image-field-button">
        <span class="material-symbols-rounded" aria-hidden="true">photo_camera</span>
        {{ $current ? 'Cambiar foto' : 'Elegir foto' }}
    </label>
    <p class="field-hint" id="{{ $id }}-hint">{{ $hint ?? 'PNG, JPG o WEBP, máx. 5 MB. Se recorta a 4:3.' }}</p>
    {{-- Estado de la optimización en el navegador ("Optimizando foto…" / tamaño final) y error si no cabe --}}
    <p class="field-hint image-field-status" data-image-status aria-live="polite"></p>
    {{-- Aviso (no error): la foto es chica y se verá borrosa en pantallas grandes --}}
    <p class="field-hint image-field-warning" id="{{ $id }}-warning" data-image-warning hidden>
        <span class="material-symbols-rounded" aria-hidden="true">info</span>
        <span data-image-warning-text></span>
    </p>
    <p class="field-error" id="{{ $id }}-client-error" data-image-error hidden>
        <span class="material-symbols-rounded" aria-hidden="true">error</span>
        <span data-image-error-text></span>
    </p>
    @if ($message)
        <p class="field-error" id="{{ $id }}-error">
            <span class="material-symbols-rounded" aria-hidden="true">error</span>
            {{ $message }}
        </p>
    @endif
</div>
