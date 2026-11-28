{{-- Panel /admin (Admin\DashboardController): resumen del sitio y accesos rápidos a cada sección.
     Cada acceso se muestra solo con su permiso; sectores y blog enlazan a sus páginas fuera del panel. --}}
@extends('layouts.panel', ['title' => 'Administración'])

@section('panel')
@php
    $user = auth()->user();
    $cards = [
        ['value' => $stats['users'], 'label' => $stats['users'] === 1 ? 'usuario' : 'usuarios', 'icon' => 'group', 'route' => 'admin.users.index', 'action' => 'Administrar usuarios', 'permission' => 'usuarios.gestionar'],
        ['value' => $stats['spots'], 'label' => $stats['spots'] === 1 ? 'sector' : 'sectores', 'icon' => 'landscape', 'route' => 'public.spots', 'action' => 'Ver sectores'],
        $user->hasPermission('blog.escribir')
            ? ['value' => $stats['entries'], 'label' => $stats['entries'] === 1 ? 'artículo del blog' : 'artículos del blog', 'icon' => 'article', 'route' => 'blog.mine', 'action' => 'Ir a mis artículos']
            : ['value' => $stats['entries'], 'label' => $stats['entries'] === 1 ? 'artículo del blog' : 'artículos del blog', 'icon' => 'article', 'route' => 'public.blog', 'action' => 'Ver el blog'],
        ['value' => $stats['comments'], 'label' => $stats['comments'] === 1 ? 'comentario visible' : 'comentarios visibles', 'icon' => 'forum', 'route' => 'admin.comments.index', 'action' => 'Revisar comentarios', 'permission' => 'comentarios.gestionar'],
        // Cuenta contenidos con reportes pendientes (varios reportes de lo mismo cuentan una vez), como la bandeja
        ['value' => $stats['reports'], 'label' => $stats['reports'] === 1 ? 'contenido con reportes pendientes' : 'contenidos con reportes pendientes', 'icon' => 'flag', 'route' => 'moderation.reports', 'action' => 'Ir a moderación', 'alert' => $stats['reports'] > 0, 'permission' => 'moderacion.gestionar'],
    ];
@endphp

<header class="panel-header">
    <h1 class="panel-title">Panel de administración</h1>
    <p class="panel-lead">Hola, {{ auth()->user()->username }}. Este es el estado del sitio hoy.</p>
</header>

<ul class="panel-stats">
    @foreach ($cards as $card)
        <li @class(['panel-stat', 'is-alert' => $card['alert'] ?? false])>
            <span class="material-symbols-rounded panel-stat-icon" aria-hidden="true">{{ $card['icon'] }}</span>
            <p class="panel-stat-value">{{ number_format($card['value'], 0, ',', '.') }} <span>{{ $card['label'] }}</span></p>
            @if (! isset($card['permission']) || $user->hasPermission($card['permission']))
                <a class="panel-stat-link" href="{{ route($card['route']) }}">{{ $card['action'] }}</a>
            @endif
        </li>
    @endforeach
</ul>
@endsection
