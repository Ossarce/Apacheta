@props(['label', 'items', 'showLabel' => false])

{{-- Fila de filtros como enlaces-chip (patrón de admin/users). $items: [['label', 'url', 'active', 'count' (opcional)]].
     showLabel muestra $label delante (cuando hay varias filas de filtros, en .panel-filters). --}}
<nav @class(['blog-tags', 'moderation-filters', 'has-label' => $showLabel]) aria-label="{{ $label }}">
    @if ($showLabel)
        <span class="filter-chips-label" aria-hidden="true">{{ $label }}</span>
    @endif
    <ul>
        @foreach ($items as $item)
            <li>
                <a href="{{ $item['url'] }}" @class(['blog-tag', 'is-active' => $item['active']]) @if ($item['active']) aria-current="true" @endif>
                    {{ $item['label'] }}
                    @isset($item['count'])
                        <span class="blog-tag-count" aria-hidden="true">{{ $item['count'] }}</span>
                        <span class="sr-only">, {{ $item['count'] }}</span>
                    @endisset
                </a>
            </li>
        @endforeach
    </ul>
</nav>
