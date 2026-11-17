{{-- Panel /admin, diseño nuevo: sidebar de secciones + contenido. Usa el layout público
     (header, tema, toasts, app.js); las vistas hijas llenan @section('panel') y opcionalmente $panelTitle.
     Cada sección se muestra solo con su permiso (config/permissions.php). Sectores (edición comunitaria +
     moderación) y escribir en el blog (/blog/mis-articulos) viven fuera del panel. Estilos en scss/layout/_panel.scss --}}
@extends('layouts.app')

@php
    $user = auth()->user();
    $sections = collect([
        ['route' => 'admin.panel', 'active' => 'admin.panel', 'icon' => 'dashboard', 'label' => 'Panel'],
        ['route' => 'admin.users.index', 'active' => 'admin.users.*', 'icon' => 'group', 'label' => 'Usuarios', 'permission' => 'usuarios.gestionar'],
        ['route' => 'admin.roles.index', 'active' => 'admin.roles.*', 'icon' => 'shield_person', 'label' => 'Roles', 'permission' => 'roles.gestionar'],
        ['route' => 'admin.comments.index', 'active' => 'admin.comments.*', 'icon' => 'forum', 'label' => 'Comentarios', 'permission' => 'comentarios.gestionar'],
        ['route' => 'admin.activity.index', 'active' => 'admin.activity.*', 'icon' => 'history', 'label' => 'Actividad', 'permission' => 'actividad.ver'],
    ])->filter(fn ($section) => ! isset($section['permission']) || $user->hasPermission($section['permission']))->all();
    $catalogs = collect([
        ['route' => 'admin.climbing-types.index', 'active' => 'admin.climbing-types.*', 'label' => 'Tipos de escalada', 'permission' => 'catalogos.gestionar'],
        ['route' => 'admin.grades.index', 'active' => 'admin.grades.*', 'label' => 'Grados', 'permission' => 'catalogos.gestionar'],
        ['route' => 'admin.grade-systems.index', 'active' => 'admin.grade-systems.*', 'label' => 'Sistemas de graduación', 'permission' => 'catalogos.gestionar'],
        ['route' => 'admin.tags.index', 'active' => 'admin.tags.*', 'label' => 'Etiquetas del blog', 'permission' => 'etiquetas-blog.gestionar'],
    ])->filter(fn ($catalog) => $user->hasPermission($catalog['permission']))->all();
    // Sección actual: el botón del menú móvil la muestra como "Estás en: …"
    $current = collect($sections)->merge($catalogs)->first(fn ($section) => request()->routeIs($section['active']))
        ?? ['label' => 'Administración'];
@endphp

@section('content')
<div class="home-band panel-page">
    <div class="contenedor panel-shell">
        {{-- Móvil: botón "Menú de administración" (con la sección actual) que despliega todas (sin scroll horizontal oculto).
             Desktop: columna fija siempre abierta. initPanelNav (app.js); sin JS el menú queda abierto. --}}
        <nav class="panel-nav" aria-label="Administración" data-panel-nav>
            <button type="button" class="panel-nav-toggle" aria-expanded="false" aria-controls="panel-nav-menu" data-panel-nav-toggle>
                <span class="material-symbols-rounded panel-nav-toggle-icon" aria-hidden="true" data-panel-nav-icon>menu</span>
                <span class="panel-nav-toggle-text">
                    <span class="panel-nav-toggle-title">Menú de administración</span>
                    <span class="panel-nav-toggle-current">Estás en: {{ $current['label'] }}</span>
                </span>
                <span class="material-symbols-rounded panel-nav-toggle-chevron" aria-hidden="true">expand_more</span>
            </button>
            <div class="panel-nav-menu" id="panel-nav-menu">
                <p class="panel-nav-title">
                    <span class="material-symbols-rounded" aria-hidden="true">admin_panel_settings</span>
                    Administración
                </p>
                <ul class="panel-nav-list">
                    @foreach ($sections as $section)
                        @php $active = request()->routeIs($section['active']); @endphp
                        <li>
                            <a href="{{ route($section['route']) }}" @class(['panel-nav-link', 'is-active' => $active])
                                @if ($active) aria-current="page" @endif>
                                <span class="material-symbols-rounded" aria-hidden="true">{{ $section['icon'] }}</span>
                                {{ $section['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($catalogs)
                <p class="panel-nav-heading" id="panel-nav-catalogs">Catálogos</p>
                <ul class="panel-nav-list panel-nav-list--sub" aria-labelledby="panel-nav-catalogs">
                    @foreach ($catalogs as $catalog)
                        @php $active = request()->routeIs($catalog['active']); @endphp
                        <li>
                            <a href="{{ route($catalog['route']) }}" @class(['panel-nav-link', 'is-active' => $active])
                                @if ($active) aria-current="page" @endif>
                                <span class="material-symbols-rounded" aria-hidden="true">category</span>
                                {{ $catalog['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
                @endif

                <ul class="panel-nav-list panel-nav-list--footer">
                    <li>
                        <a href="{{ route('public.home') }}" class="panel-nav-link">
                            <span class="material-symbols-rounded" aria-hidden="true">home</span>
                            Volver al sitio
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="panel-content">
            @yield('panel')
        </div>
    </div>
</div>

@include('partials.confirm-dialog')
@endsection
