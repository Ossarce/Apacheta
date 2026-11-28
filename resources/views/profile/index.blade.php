@extends('layouts.app')

{{-- Los errores de la edición se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')

@php
    $isOwner = Auth::id() === $user->id;
    // Abre en modo edición con ?editar=1 o si volvió con errores (envío sin JS), también los de grados
    $editing = $isOwner && (request()->boolean('editar') || $errors->hasAny([
        ...array_map(fn ($f) => "profile.$f", ['first_name', 'last_name', 'avatar', 'location', 'bio', 'website', 'instagram', 'facebook']),
        'grades.route_system_id', 'grades.boulder_system_id',
    ]));
@endphp

<div class="home-band profile-page">
    <div class="contenedor">
        <article class="profile-card" data-profile-editor>
            <div class="profile-view" data-profile-view @if ($editing) hidden @endif>
                @include('profile.partials.card-view')
            </div>

            @if ($isOwner)
                @include('profile.partials.edit-form')
            @endif

            <section class="profile-favorites" aria-labelledby="favoritos-title">
                <h2 id="favoritos-title">Sectores favoritos</h2>
                @php $favoriteSpots = $user->favorites->pluck('spot')->filter(); @endphp
                @if ($favoriteSpots->isEmpty())
                    <p class="profile-empty">Todavía no hay sectores favoritos.</p>
                @else
                    <ul>
                        @foreach ($favoriteSpots as $spot)
                            <li><a href="{{ route('public.spot', $spot->id) }}">{{ $spot->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Logros: oculto hasta tener datos reales (antes era una lista fija, igual para todos).
            <section class="profile-achievements">
                <h2>Logros</h2>
                <ul>
                    <li>Escaló a vista Solo Para Cobardes (5.11a)</li>
                    <li>Flasheó Demetrio (V4)</li>
                    <li>Escaló a vista Pitufo Gruñon (5.10d)</li>
                    <li>Escaló a vista Cochinillo Valenciano (5.11b)</li>
                    <li>Escaló a vista Para Cobardes (5.11a)</li>
                    <li>Escaló Tritón (5.10c)</li>
                </ul>
            </section> --}}

            {{-- Seguidores / seguidos: pausado hasta nuevo aviso. --}}
        </article>
    </div>
</div>

{{-- Actividad del usuario: aportes a sectores y, debajo, entradas del blog (cada uno en su panel) --}}
<section class="home-band profile-activity">
    <div class="contenedor profile-activity-grid">
        {{-- Aportes (activity_log): los 5 más recientes; el resto en /profile/{id}/aportes --}}
        <section class="profile-column" id="aportes" aria-labelledby="aportes-title">
            <header class="profile-column-head">
                <h2 class="detail-section-title" id="aportes-title">Aportes a sectores</h2>
                {{-- Siempre presente (aunque sea 0) --}}
                <p class="profile-column-count">{{ $contributionsCount }} {{ $contributionsCount === 1 ? 'aporte' : 'aportes' }} a sectores, zonas y vías</p>
            </header>

            @if ($contributionsCount)
                <ol class="history-list">
                    @foreach ($contributions as $activity)
                        @include('community.partials.activity-item', ['showUser' => false, 'showSpot' => true])
                    @endforeach
                </ol>
                @if ($contributionsCount > $contributions->count())
                    <a class="button-outline button-small profile-column-more" href="{{ route('profile.contributions', $user->id) }}">Ver todos los aportes</a>
                @endif
            @elseif ($isOwner)
                <p class="profile-column-empty">
                    Aún no has aportado.
                    @can('create', App\Models\Spot::class)
                        ¿Conoces un sector que no está? <a href="{{ route('spots.community.create') }}">Agrégalo</a> o mejora uno existente.
                    @else
                        Verifica tu correo para sumar y editar sectores.
                    @endcan
                </p>
            @else
                <p class="profile-column-empty">{{ $user->username }} aún no tiene aportes.</p>
            @endif
        </section>

        {{-- Entradas del blog (paginadas; el fragmento #entradas baja a esta columna) --}}
        <section class="profile-column" id="entradas" aria-labelledby="entradas-title">
            <header class="profile-column-head">
                <h2 class="detail-section-title" id="entradas-title">Entradas del blog</h2>
                <p class="profile-column-count">{{ $entries->total() }} {{ $entries->total() === 1 ? 'entrada publicada' : 'entradas publicadas' }}</p>
            </header>

            @if ($entries->isEmpty())
                <p class="profile-column-empty">{{ $isOwner ? 'Aún no has publicado entradas.' : $user->username . ' aún no ha publicado entradas.' }}</p>
            @else
                @include('public.bloglisting')
                <x-pagination :items="$entries" />
            @endif
        </section>
    </div>
</section>

@endsection
