<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        {{-- Lo lee el JS (favoritos). En el head: con navegación sin recarga el head se actualiza en cada página --}}
        <meta name="logged-in" content="{{ Auth::check() ? 'true' : 'false' }}">
        {{-- Navegación sin recarga (Turbo): transición entre páginas donde el navegador la soporta. La página puede
             apagar la caché de Turbo (@push('head'), p. ej. editores); por defecto no se muestra una copia vieja
             mientras carga la nueva, solo al volver atrás --}}
        <meta name="view-transition" content="same-origin">
        @stack('head')
        <meta name="turbo-cache-control" content="no-preview">
        <title>{{isset($title) ? "$title | Apacheta" : "Apacheta"}}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/base/favicon/favicon.svg') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/base/favicon/favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/base/favicon/favicon-16x16.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/base/favicon/apple-touch-icon.png') }}">
        <link rel="icon" sizes="192x192" href="{{ asset('images/base/favicon/android-chrome-192x192.png') }}">
        <link rel="icon" sizes="512x512" href="{{ asset('images/base/favicon/android-chrome-512x512.png') }}">
        {{-- Tema elegido a mano (light/dark), aplicado antes de pintar para evitar parpadeo.
             Vale solo mientras el sistema siga en el modo que tenía al elegir (theme-system):
             si el sistema cambió, se descarta y se sigue al sistema. Misma lógica en app.js. --}}
        <script>
            try {
                const theme = localStorage.getItem('theme');
                const system = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                if ((theme === 'light' || theme === 'dark') && localStorage.getItem('theme-system') === system) {
                    document.documentElement.dataset.theme = theme;
                } else {
                    localStorage.removeItem('theme');
                    localStorage.removeItem('theme-system');
                }
            } catch (e) {}
        </script>
        @vite('resources/scss/app.scss')
        {{-- Material Symbols: solo los íconos usados (icon_names en orden alfabético; agregar aquí al migrar) --}}
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=add,add_photo_alternate,admin_panel_settings,archive,arrow_back,arrow_downward,arrow_upward,article,category,check,check_circle,chevron_left,chevron_right,close,dark_mode,dashboard,delete,delete_sweep,directions,directions_bike,directions_bus,directions_car,edit,edit_note,error,expand_more,favorite,filter_alt_off,fit_screen,flag,forum,group,history,home,inbox,info,landscape,light_mode,link,location_on,lock,logout,menu,merge,person,photo_camera,redo,remove,reply,restart_alt,restore_from_trash,save,schedule,search,sell,shield_person,signal_cellular_alt,straighten,task_alt,touch_app,tune,undo,visibility,visibility_off,warning,zoom_in,zoom_out&display=block">
        {{-- Sin Boxicons, jQuery, DataTables, Quill ni SweetAlert: el sitio público ya no los usa (siguen en layouts/admin) --}}
        {{-- Estilos o scripts propios de una página. Leaflet y Quill ya no van aquí: los carga app.js cuando la página los usa --}}
        @stack('styles')
    </head>
    {{-- .site: tema (fondo y texto base) solo en el sitio público; el admin aún no está migrado --}}
    <body class="site">
        <a class="skip-link" href="#contenido">Saltar al contenido</a>
        {{-- Portada: arranca flotando sobre el hero (sin .sticky), así no hay un fundido de barra opaca a transparente al cargar --}}
        <header class="header {{ request()->is('/') ? 'inicio' : 'sticky' }}">
            <div class="contenedor contenido-header sticky-header">
                <div class="barra">
                    <a href="{{ route('public.home') }}">
                        <img class="logo-header logo-oscuro" src="{{ asset('images/base/logo-dark.svg')}}" alt="Apacheta, inicio" width="715" height="135">
                        <img class="logo-header logo-claro" src="{{ asset('images/base/logo.svg')}}" alt="Apacheta, inicio" width="715" height="135">
                    </a>
                    <button type="button" class="theme-toggle theme-toggle--mobile" data-theme-toggle aria-label="Cambiar tema">
                        <span class="material-symbols-rounded" aria-hidden="true">dark_mode</span>
                    </button>
                    <div class="mobile-menu">
                        <button type="button" class="hamburguer-menu" aria-label="Abrir menú" aria-expanded="false" aria-controls="main-nav">
                            <span class="material-symbols-rounded hamburger" aria-hidden="true">menu</span>
                        </button>
                        <div class="auth-menu">
                            @auth
                                <a href="{{ route('profile.index', ['id' => auth()->user()->id]) }}">
                                    <span class="material-symbols-rounded icon-fill" aria-hidden="true">person</span>
                                    <p>{{ auth()->user()->username }}</p>
                                </a>
                            @else
                                <a href="{{ route('login') }}" aria-label="Iniciar sesión"><span class="material-symbols-rounded" aria-hidden="true">person</span></a>
                            @endauth
                        </div>
                    </div>
                    <nav class="nav-bar" id="main-nav" aria-label="Principal">
                        <a href="{{ route('public.spots') }}" @class(['is-active' => request()->routeIs('public.spots', 'public.spot', 'public.zone')]) @if (request()->routeIs('public.spots', 'public.spot', 'public.zone')) aria-current="page" @endif>Sectores</a>
                        <a href="{{ route('public.blog') }}" @class(['is-active' => request()->routeIs('public.blog', 'public.entry')]) @if (request()->routeIs('public.blog', 'public.entry')) aria-current="page" @endif>Blog</a>
                        <a href="{{ route('public.us') }}" @class(['is-active' => request()->routeIs('public.us')]) @if (request()->routeIs('public.us')) aria-current="page" @endif>Nosotros</a>
                        <div class="auth-container">
                            @auth
                                @include('partials.user-menu')
                            @else
                                <a class="auth-button" href="{{ route('login') }}">Inicia sesión</a>
                                <a class="auth-button sign-up" href="{{ route('register') }}">Regístrate</a>
                            @endauth
                        </div>
                        <button type="button" class="theme-toggle theme-toggle--desktop" data-theme-toggle aria-label="Cambiar tema">
                            <span class="material-symbols-rounded" aria-hidden="true">dark_mode</span>
                        </button>
                    </nav>
                </div>
            </div>
        </header>

        {{-- Un solo <main> para todo el contenido de la página (las vistas no abren el suyo) --}}
        <main id="contenido" class="site-main" tabindex="-1">
            @yield('content')
        </main>

        <footer class="site-footer">
            <div class="contenedor site-footer-inner">
                <a class="footer-brand" href="{{ route('public.home') }}">
                    <img class="footer-logo logo-oscuro" src="{{ asset('images/base/logo-dark.svg') }}" alt="Apacheta" width="715" height="135" loading="lazy">
                    <img class="footer-logo logo-claro" src="{{ asset('images/base/logo.svg') }}" alt="Apacheta" width="715" height="135" loading="lazy">
                </a>
                <nav class="footer-nav" aria-label="Pie de página">
                    <a href="{{ route('public.spots') }}">Sectores</a>
                    <a href="{{ route('public.blog') }}">Blog</a>
                    <a href="{{ route('public.us') }}#contacto">Contacto</a>
                    <a href="{{ route('public.us') }}">Nosotros</a>
                </nav>
                <p class="footer-legal">&copy; {{ date('Y') }} Apacheta · OSSVRC</p>
            </div>
            {{-- Compromiso de PRODUCT.md: la información es comunitaria y referencial; escalar es riesgoso --}}
            <p class="contenedor footer-note">La información de Apacheta la aporta la comunidad y es referencial. La escalada es una actividad de riesgo: evalúa siempre las condiciones del lugar y usa el equipo adecuado.</p>
        </footer>

        @include('partials.toasts')
        @stack('scripts')
        @vite('resources/js/app.js')
    </body>
</html>
