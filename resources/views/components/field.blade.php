@props(['name', 'label', 'type' => 'text', 'as' => 'input', 'value' => null, 'hint' => null])

{{-- Campo de formulario: label + control + error bajo el campo (estilos .field en scss/layout/_form-card.scss).
     'name' admite notación de puntos (contact.name → name="contact[name]", id="contact-name").
     as="input|textarea|select"; en select, el slot trae los <option>. Los atributos extra van al control.
     hint: ayuda bajo el campo (p. ej. reglas de la contraseña), leída junto al campo (aria-describedby).
     type="password" suma el botón para mostrar/ocultar lo escrito (initPasswordToggles en app.js). --}}
@php
    $parts = explode('.', $name);
    $inputName = array_shift($parts) . implode('', array_map(fn ($part) => "[{$part}]", $parts));
    $id = str_replace('.', '-', $name);
    $message = $errors->first($name);
    $current = old($name, $value);
    // aria-describedby propio (p. ej. un contador) + el del error, sin que uno pise al otro
    $describedBy = trim($attributes->get('aria-describedby', '') . ($hint ? " {$id}-hint" : '') . ($message ? " {$id}-error" : ''));
    $aria = array_filter(['aria-invalid' => $message ? 'true' : null, 'aria-describedby' => $describedBy ?: null]);
    $attributes = $attributes->except('aria-describedby');
@endphp

<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>

    @if ($as === 'textarea')
        <textarea id="{{ $id }}" name="{{ $inputName }}" {{ $attributes->merge($aria) }}>{{ $current }}</textarea>
    @elseif ($as === 'select')
        <div class="field-select">
            <select id="{{ $id }}" name="{{ $inputName }}" {{ $attributes->merge($aria) }}>
                {{ $slot }}
            </select>
            <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
        </div>
    @elseif ($type === 'password')
        {{-- Botón oculto sin JS (no haría nada); app.js lo muestra y alterna el type del input --}}
        <div class="field-password">
            <input id="{{ $id }}" name="{{ $inputName }}" type="password" {{ $attributes->merge($aria) }}>
            <button type="button" class="field-password-toggle" data-password-toggle aria-controls="{{ $id }}"
                aria-pressed="false" aria-label="Mostrar contraseña" hidden>
                <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
            </button>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $inputName }}" type="{{ $type }}" value="{{ $current }}"
            {{ $attributes->merge($aria) }}>
    @endif

    @if ($hint)
        <p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif

    @if ($message)
        <p class="field-error" id="{{ $id }}-error">
            <span class="material-symbols-rounded" aria-hidden="true">error</span>
            {{ $message }}
        </p>
    @endif
</div>
