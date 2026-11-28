@extends('layouts.app', ['title' => $entry->exists ? 'Editar artículo' : 'Escribir artículo'])

{{-- Escribir o editar un artículo del blog (Blog\EntryController; permisos blog.escribir / blog.editar-todos).
     Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@include('community.partials.rich-text-assets')

@section('content')
@php
    $editing = $entry->exists;
    $imageUrl = $editing && $entry->image ? App\Support\ImageUploader::cover(App\Support\ImageUploader::BLOG, $entry->image)['src'] : null;
    $oldTags = old('entry.tags', $editing ? $entry->tags->pluck('category_name')->all() : []);
    $tagsText = is_array($oldTags) ? implode(', ', $oldTags) : (string) $oldTags;
    $tagsError = $errors->first('entry.tags') ?: collect($errors->get('entry.tags.*'))->flatten()->first();
@endphp

<x-form-card :photo="false"
    :title="$editing ? 'Editar artículo' : 'Escribir artículo'"
    :lead="$editing ? 'Los cambios se publican al guardar.' : 'El artículo se publica al instante en el blog.'">
    <x-slot:breadcrumb>
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.blog') }}">Blog</a></li>
                <li><a href="{{ route('blog.mine') }}">Mis artículos</a></li>
                @if ($editing)
                    <li><a href="{{ route('public.entry', $entry->id) }}">{{ $entry->title }}</a></li>
                    <li aria-current="page">Editar</li>
                @else
                    <li aria-current="page">Escribir artículo</li>
                @endif
            </ol>
        </nav>
    </x-slot:breadcrumb>

    <form method="POST" class="form-card-form community-form" enctype="multipart/form-data" novalidate
        action="{{ $editing ? route('blog.update', $entry->id) : route('blog.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-field name="entry.title" label="Título" :value="$entry->title" required maxlength="150" />

        {{-- Etiquetas: pool existente + nuevas (initTagInput en app.js). Sin JS es un texto separado por comas;
             con JS se vuelve chips con hidden entry[tags][] y sugerencias del servidor. --}}
        <div class="field tag-input" data-tag-input data-suggest-url="{{ route('blog.tags.suggest') }}"
            data-max="{{ \App\Http\Controllers\Blog\EntryController::MAX_TAGS }}" data-field-name="entry[tags][]">
            <label for="entry-tags">Etiquetas</label>
            <p class="field-hint" id="entry-tags-hint">
                Elige de las sugerencias o escribe una nueva y presiona Enter. Si ya existe (aunque cambien mayúsculas o tildes) se usa la existente. Hasta {{ \App\Http\Controllers\Blog\EntryController::MAX_TAGS }}.
            </p>
            <div class="tag-input-control" data-tag-control>
                <ul class="tag-input-chips" data-tag-chips aria-label="Etiquetas elegidas"></ul>
                <input type="text" id="entry-tags" name="entry[tags]" value="{{ $tagsText }}" autocomplete="off"
                    maxlength="{{ \App\Models\EntryCategory::MAX_LENGTH }}" placeholder="Ej.: escalada deportiva, boulder"
                    aria-describedby="entry-tags-hint{{ $tagsError ? ' entry-tags-error' : '' }}"
                    @if ($tagsError) aria-invalid="true" @endif data-tag-text>
            </div>
            <ul class="tag-input-listbox" id="entry-tags-listbox" role="listbox" aria-label="Sugerencias de etiquetas" data-tag-listbox hidden></ul>
            <p class="sr-only" aria-live="polite" data-tag-status></p>
            @if ($tagsError)
                <p class="field-error" id="entry-tags-error">
                    <span class="material-symbols-rounded" aria-hidden="true">error</span>
                    {{ $tagsError }}
                </p>
            @endif
        </div>

        @include('community.partials.image-field', [
            'name' => 'entry.image',
            'label' => 'Imagen principal',
            'current' => $imageUrl,
            'required' => ! $editing,
        ])

        @include('community.partials.rich-text-field', [
            'name' => 'entry.description',
            'label' => 'Contenido',
            'value' => $entry->description,
            'hint' => 'Mínimo 50 caracteres. Puedes usar subtítulos, listas, citas y enlaces.',
        ])

        <div class="community-actions">
            <a class="button-outline" href="{{ $editing ? route('public.entry', $entry->id) : route('blog.mine') }}">Cancelar</a>
            <button type="submit" class="button-primary">{{ $editing ? 'Guardar cambios' : 'Publicar artículo' }}</button>
        </div>
    </form>
</x-form-card>
@endsection
