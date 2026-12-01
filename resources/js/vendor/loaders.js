// Librerías pesadas que solo usan algunas páginas: se descargan la primera vez que una página las pide (import()) y
// quedan en memoria para las siguientes. Antes venían de CDNs al final del body.

let leafletPromise = null;
let clusterPromise = null;
let quillPromise = null;

// Leaflet 1.9.4. Con un bundler, Leaflet no encuentra las imágenes del marcador por defecto (las busca junto a su
// CSS): se le pasan las URLs que genera Vite.
export function loadLeaflet() {
    leafletPromise ??= (async () => {
        const [{ default: L }, icon, icon2x, shadow] = await Promise.all([
            import('leaflet'),
            import('leaflet/dist/images/marker-icon.png'),
            import('leaflet/dist/images/marker-icon-2x.png'),
            import('leaflet/dist/images/marker-shadow.png'),
            import('leaflet/dist/leaflet.css'),
        ]);
        delete L.Icon.Default.prototype._getIconUrl;
        L.Icon.Default.mergeOptions({ iconUrl: icon.default, iconRetinaUrl: icon2x.default, shadowUrl: shadow.default });
        // Leaflet.markercluster es un plugin clásico: se engancha a la variable global L
        window.L = L;
        return L;
    })();
    return leafletPromise;
}

// Leaflet + Leaflet.markercluster 1.5.3 (mapa de la portada)
export function loadLeafletCluster() {
    clusterPromise ??= loadLeaflet().then(async (L) => {
        await Promise.all([
            import('leaflet.markercluster'),
            import('leaflet.markercluster/dist/MarkerCluster.css'),
            import('leaflet.markercluster/dist/MarkerCluster.Default.css'),
        ]);
        return L;
    });
    return clusterPromise;
}

// Quill 2.0.3 (la 2.0.2 cambia los espacios por &nbsp; en getSemanticHTML)
export function loadQuill() {
    quillPromise ??= Promise.all([import('quill'), import('quill/dist/quill.snow.css')])
        .then(([{ default: Quill }]) => Quill);
    return quillPromise;
}
