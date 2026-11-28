{{-- Menú de usuario del header: un solo botón con el nombre que despliega los accesos según permisos
     (perfil, Mis artículos, Moderación con su contador, Administración) y Cerrar sesión. Ícono + texto en
     cada ítem. Desde tablet es un popover (initUserMenu en app.js); en móvil, dentro del panel de la
     hamburguesa, la lista se ve siempre abierta. Sin JS queda abierto. Estilos en scss/layout/_nav.scss. --}}
@php
    $user = auth()->user();
    $pendingReports = $user->canModerate() ? App\Models\Report::pendingSubjectsCount() : 0;
    $items = array_filter([
        ['route' => route('profile.index', ['id' => $user->id]), 'active' => request()->routeIs('profile.*'), 'icon' => 'person', 'label' => 'Mi perfil'],
        $user->can('create', App\Models\Entry::class)
            ? ['route' => route('blog.mine'), 'active' => request()->routeIs('blog.*'), 'icon' => 'edit_note', 'label' => 'Mis artículos'] : null,
        $user->canModerate()
            ? ['route' => route('moderation.reports'), 'active' => request()->routeIs('moderation.*'), 'icon' => 'shield_person', 'label' => 'Moderación', 'count' => $pendingReports] : null,
        $user->hasPanelAccess()
            ? ['route' => route('admin.panel'), 'active' => request()->routeIs('admin.*'), 'icon' => 'admin_panel_settings', 'label' => 'Administración'] : null,
    ]);
@endphp
<div class="user-menu" data-user-menu>
    <button type="button" class="auth-button user-menu-toggle" aria-expanded="true" aria-controls="user-menu-list" data-user-menu-toggle>
        <img src="{{ asset('images/base/climb-person-people-climber-svgrepo-com-orange.svg') }}" alt="">
        <span class="user-menu-name">{{ $user->username }}</span>
        @if ($pendingReports)
            <span class="user-menu-dot" aria-hidden="true"></span>
            <span class="sr-only">({{ $pendingReports }} {{ $pendingReports === 1 ? 'contenido reportado' : 'contenidos reportados' }})</span>
        @endif
        <span class="material-symbols-rounded user-menu-chevron" aria-hidden="true">expand_more</span>
    </button>
    <ul class="user-menu-list" id="user-menu-list" data-user-menu-list>
        @foreach ($items as $item)
            <li>
                <a @class(['user-menu-link', 'is-active' => $item['active']]) href="{{ $item['route'] }}"
                    @if ($item['active']) aria-current="page" @endif>
                    <span class="material-symbols-rounded" aria-hidden="true">{{ $item['icon'] }}</span>
                    <span class="user-menu-label">{{ $item['label'] }}</span>
                    @if (! empty($item['count']))
                        <span class="user-menu-count">
                            {{ $item['count'] > 99 ? '99+' : $item['count'] }}<span class="sr-only"> {{ $item['count'] === 1 ? 'contenido reportado' : 'contenidos reportados' }}</span>
                        </span>
                    @endif
                </a>
            </li>
        @endforeach
        <li class="user-menu-separator" aria-hidden="true"></li>
        <li>
            {{-- Formulario POST real: cierra sesión también sin JS (antes era un link que app.js convertía en POST) --}}
            <form method="POST" action="{{ route('logout') }}" class="user-menu-logout">
                @csrf
                <button type="submit" class="user-menu-link user-menu-link--danger">
                    <span class="material-symbols-rounded" aria-hidden="true">logout</span>
                    <span class="user-menu-label">Cerrar sesión</span>
                </button>
            </form>
        </li>
    </ul>
</div>
