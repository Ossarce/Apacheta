{{-- Quill 2.0.3 (la 2.0.2 cambia los espacios por &nbsp; en getSemanticHTML) solo en las páginas con editor (el layout público ya no lo carga). Lo inicializa initRichText (app.js). --}}
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
@endpush
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
@endpush
