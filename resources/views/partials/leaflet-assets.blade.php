{{-- Leaflet 1.9.4 solo en las páginas con mapa (portada y formulario de sector), no en todo el sitio.
     Los scripts van al final del body (stack scripts), antes de app.js: no bloquean el render y
     L ya existe en DOMContentLoaded, cuando lo usan el mapa de la portada e initLocationPicker.
     $cluster = true agrega Leaflet.markercluster 1.5.3 (mapa de la portada). --}}
@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    @endpush
@endonce
@if ($cluster ?? false)
    @once
        @push('styles')
            <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
            <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
        @endpush
        @push('scripts')
            <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
        @endpush
    @endonce
@endif
