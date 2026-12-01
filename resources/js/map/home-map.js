import { loadLeafletCluster } from '../vendor/loaders.js';
import { lockMapUntilClick } from './lock.js';

// Mapa de sectores de la portada. Los datos vienen de <script type="application/json" id="home-map-data">
// (public/home.blade.php). Al salir de la página (signal) se destruye el mapa.
export async function initHomeMap(signal) {
    const container = document.getElementById('map');
    const data = document.getElementById('home-map-data');
    if (!container || !data) return; // sin sectores no se dibuja el mapa

    const spots = JSON.parse(data.textContent);
    const L = await loadLeafletCluster();
    if (signal?.aborted || !container.isConnected) return; // se navegó mientras cargaba Leaflet

    const map = L.map(container).setView([-33.4372, -70.6506], 4);

    // Bloqueado hasta un clic, para no quedar "pegado" al hacer scroll
    lockMapUntilClick(map, document.querySelector('[data-map-lock]'));

    // Tiles de OpenStreetMap. Si no carga ninguno (sin señal), se muestra .map-error
    let tilesLoaded = false;
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
    })
        .on('tileload', () => { tilesLoaded = true; })
        .on('tileerror', () => {
            if (!tilesLoaded) document.querySelector('.map-error')?.removeAttribute('hidden');
        })
        .addTo(map);

    const markers = L.markerClusterGroup();

    // El popup se arma con nodos (textContent), no con HTML: así un nombre con caracteres especiales no puede
    // inyectar marcado.
    spots.forEach(spot => {
        const card = document.createElement('div');
        card.className = 'marker-card';
        const name = document.createElement('p');
        name.className = 'marker-card-name';
        name.textContent = spot.name;
        const meta = document.createElement('p');
        meta.className = 'marker-card-meta';
        meta.textContent = [spot.climbingTypeName, spot.lines].filter(Boolean).join(' · ');
        const region = document.createElement('p');
        region.className = 'marker-card-meta';
        region.textContent = spot.region || '';
        const link = document.createElement('a');
        link.className = 'marker-card-link';
        link.href = spot.url;
        link.textContent = 'Ver sector';
        card.append(name, ...(spot.region ? [region] : []), meta, link);

        markers.addLayer(L.marker([spot.latitude, spot.longitude]).bindPopup(card));
    });

    map.addLayer(markers);

    // Al salir de la página: detener animaciones pendientes antes de destruir el mapa (si no, un zoom o un cluster
    // a medio animar busca su capa ya borrada y lanza un error)
    signal?.addEventListener('abort', () => {
        map.stop();
        markers.clearLayers();
        map.remove();
    }, { once: true });

    // Encuadrar los sectores. Margen extra abajo: ahí va la píldora "explorar el mapa", que así no tapa ningún marcador
    if (spots.length) {
        map.fitBounds(markers.getBounds(), {
            paddingTopLeft: [40, 40],
            paddingBottomRight: [40, 96],
            maxZoom: 10,
            animate: false, // primer encuadre sin animación: no hay nada que ver moverse aún
        });
    }
}
