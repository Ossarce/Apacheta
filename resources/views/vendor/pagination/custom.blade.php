{{-- Paginación (estilos en scss/layout/_pagination.scss). Anterior/Siguiente como botones outline y números en círculo;
     en móvil los números se reemplazan por "Página X de Y". --}}
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Paginación">
        <ul class="pagination__list">
            {{-- Anterior --}}
            <li class="pagination__item {{ $paginator->onFirstPage() ? 'pagination__item--disabled' : '' }}">
                @if ($paginator->onFirstPage())
                    <span class="pagination__link pagination__link--step" aria-disabled="true">
                        <span class="material-symbols-rounded" aria-hidden="true">chevron_left</span>
                        <span class="pagination__step-text">Anterior</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" class="pagination__link pagination__link--step" rel="prev">
                        <span class="material-symbols-rounded" aria-hidden="true">chevron_left</span>
                        <span class="pagination__step-text">Anterior</span>
                    </a>
                @endif
            </li>

            {{-- Móvil: en lugar de los números --}}
            <li class="pagination__item pagination__status" aria-hidden="true">
                Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}
            </li>

            {{-- Números de página --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="pagination__item pagination__item--page pagination__item--gap" aria-hidden="true">
                        <span class="pagination__link">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="pagination__item pagination__item--page">
                            @if ($page == $paginator->currentPage())
                                <span class="pagination__link pagination__link--current" aria-current="page">
                                    <span class="sr-only">Página </span>{{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="pagination__link">
                                    <span class="sr-only">Página </span>{{ $page }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            {{-- Siguiente --}}
            <li class="pagination__item {{ $paginator->hasMorePages() ? '' : 'pagination__item--disabled' }}">
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" class="pagination__link pagination__link--step" rel="next">
                        <span class="pagination__step-text">Siguiente</span>
                        <span class="material-symbols-rounded" aria-hidden="true">chevron_right</span>
                    </a>
                @else
                    <span class="pagination__link pagination__link--step" aria-disabled="true">
                        <span class="pagination__step-text">Siguiente</span>
                        <span class="material-symbols-rounded" aria-hidden="true">chevron_right</span>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
