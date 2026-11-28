@props(['storeUrl', 'titleNew', 'titleEdit', 'submitNew', 'submitEdit', 'icon' => 'category', 'fields' => ['name']])

{{-- Diálogo crear/editar de un catálogo del panel (<dialog> nativo; initCatalogDialog en app.js). Lo abren
     [data-catalog-new] y [data-catalog-edit] (data-catalog-url + data-catalog-values: JSON {campo: valor}),
     que rellenan action, método, título y campos. El slot trae los campos (<x-field>, con data-catalog-field).
     Si la validación falla, la página vuelve con data-catalog-open y old('edit_url') para reabrirlo con lo escrito. --}}
@php
    $editUrl = old('edit_url');
    $reopen = $errors->hasAny($fields);
@endphp
<dialog class="confirm-dialog report-dialog role-dialog" data-catalog-dialog data-store-url="{{ $storeUrl }}"
    data-title-new="{{ $titleNew }}" data-title-edit="{{ $titleEdit }}"
    data-submit-new="{{ $submitNew }}" data-submit-edit="{{ $submitEdit }}"
    aria-labelledby="catalog-dialog-title" @if ($reopen) data-catalog-open @endif>
    <form method="POST" action="{{ $editUrl ?: $storeUrl }}" class="report-dialog-body" data-catalog-form>
        @csrf
        <input type="hidden" name="_method" value="PUT" data-catalog-method @disabled(! $editUrl)>
        <input type="hidden" name="edit_url" value="{{ $editUrl }}" data-catalog-url>

        <header class="report-dialog-head">
            <span class="material-symbols-rounded report-dialog-icon" aria-hidden="true">{{ $icon }}</span>
            <div>
                <h2 class="report-dialog-title" id="catalog-dialog-title" data-catalog-title>{{ $editUrl ? $titleEdit : $titleNew }}</h2>
            </div>
        </header>

        {{ $slot }}

        <div class="confirm-dialog-actions report-dialog-actions">
            <button type="button" class="button-outline" data-catalog-cancel>Cancelar</button>
            <button type="submit" class="button-primary" data-catalog-submit>{{ $editUrl ? $submitEdit : $submitNew }}</button>
        </div>
    </form>
</dialog>
