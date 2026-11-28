{{-- Resultados del blog: cards + paginación. Lo reemplaza initBlogTags (app.js) al filtrar o paginar. --}}
@if ($entries->isEmpty())
    {{-- Sin filtro (blog vacío) o con una etiqueta sin artículos en esta página --}}
    <p class="blog-empty">{{ ($activeTag ?? null) ? 'No hay artículos con esta etiqueta todavía.' : 'Todavía no hay artículos publicados.' }}</p>
@else
    @include('public.bloglisting')
    <x-pagination :items="$entries" />
@endif
