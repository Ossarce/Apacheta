import { listen } from '../lifecycle.js';

// Mapa Leaflet bloqueado hasta un clic/toque: evita quedar "pegado" al hacer scroll sobre él.
// Se vuelve a bloquear al tocar fuera, al sacar el mouse o con Escape.
const MAP_HANDLERS = ['scrollWheelZoom', 'dragging', 'touchZoom', 'doubleClickZoom', 'boxZoom', 'keyboard'];

export function lockMapUntilClick(map, card) {
    if (!map || !card) return;
    const unlockBtn = card.querySelector('.map-unlock');

    function setLocked(locked) {
        MAP_HANDLERS.forEach(name => map[name]?.[locked ? 'disable' : 'enable']());
        // El CSS oculta .map-unlock (visibility) cuando no está bloqueado
        card.classList.toggle('is-locked', locked);
    }

    setLocked(true);

    unlockBtn?.addEventListener('click', function() {
        setLocked(false);
        map.getContainer().focus({ preventScroll: true });

        // Móvil: el mapa arranca bajo para no tapar los sectores y crece al explorarlo (una sola vez,
        // no se encoge al bloquear: cambiar el alto bajo el dedo del usuario desorienta). En tablet+ el
        // CSS no cambia el alto, así que esto no hace nada.
        if (!card.classList.contains('is-expanded')) {
            card.classList.add('is-expanded');
            const container = map.getContainer();
            const refresh = () => map.invalidateSize({ pan: false });
            container.addEventListener('transitionend', refresh, { once: true });
            // Sin transición (reduced motion o tablet+) no hay transitionend
            requestAnimationFrame(refresh);
        }
    });

    // Móvil: "Reducir mapa" deshace la expansión de forma explícita (nunca se encoge solo bajo el dedo)
    card.querySelector('.map-collapse')?.addEventListener('click', function() {
        card.classList.remove('is-expanded');
        setLocked(true);
        const container = map.getContainer();
        const refresh = () => map.invalidateSize({ pan: false });
        container.addEventListener('transitionend', refresh, { once: true });
        requestAnimationFrame(refresh);
        unlockBtn?.focus({ preventScroll: true });
    });

    listen(document, 'pointerdown', function(e) {
        if (!card.classList.contains('is-locked') && !card.contains(e.target)) setLocked(true);
    });
    card.addEventListener('mouseleave', function() {
        if (!card.classList.contains('is-locked')) setLocked(true);
    });
    card.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !card.classList.contains('is-locked')) {
            setLocked(true);
            unlockBtn?.focus();
        }
    });
}
