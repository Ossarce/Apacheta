{{-- Invitación a aportar (portada y /spots). Cada visitante ve su siguiente paso real:
     verificado → agregar sector; sin verificar → verificar el correo; invitado → crear cuenta. --}}
<section class="cta-band" id="colabora" aria-labelledby="colabora-title">
    <div class="contenedor">
        <div class="cta-band-content">
            <h2 id="colabora-title">{{ $title }}</h2>
            @can('create', App\Models\Spot::class)
                <p>Súmalo tú: puedes agregar sectores y corregir los que ya están. Cada cambio queda en el historial del sector.</p>
                <a href="{{ route('spots.community.create') }}" class="button-primary">Agregar un sector</a>
            @else
                @auth
                    <p>Verifica tu correo y podrás agregar sectores y corregir los que ya están.</p>
                    <a href="{{ route('verification.notice') }}" class="button-primary">Verificar mi correo</a>
                @else
                    <p>Summit Horns lo armamos entre escaladores: crea tu cuenta, verifica tu correo y suma o corrige sectores.</p>
                    <div class="cta-band-actions">
                        <a href="{{ route('register') }}" class="button-primary">Crear cuenta</a>
                        <a href="{{ route('login') }}" class="link-on-photo">Ya tengo cuenta</a>
                    </div>
                @endauth
            @endcan
        </div>
    </div>
</section>
