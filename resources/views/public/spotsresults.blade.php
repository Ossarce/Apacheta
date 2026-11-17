@if ($spots->isEmpty())
    <p class="spots-empty">Ningún sector coincide con tu búsqueda. Prueba con otros filtros.</p>
@else
    @include('public.spotslisting', ['eagerFirst' => true])
    <x-pagination :items="$spots" />
@endif
