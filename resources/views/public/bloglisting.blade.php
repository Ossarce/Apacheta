<div class="entries-grid" id="entries-container" data-current-page="1">
    @foreach($entries as $entry)
    {{-- Toda la card lleva a la entrada (el link del título se estira sobre la card); el autor queda por encima y lleva a su perfil --}}
    <article class="blog-entry">
        <div class="entry-photo">
            @php $cover = App\Support\ImageUploader::cover(App\Support\ImageUploader::BLOG, $entry->image); @endphp
            <img loading="lazy" src="{{ $cover['src'] }}" srcset="{{ $cover['srcset'] }}" sizes="(max-width: 768px) 95vw, 560px" alt="" width="800" height="600">
        </div>
        <div class="entry-body">
            {{-- Etiquetas: texto (la card entera ya es un link); máximo 3 y "+N" --}}
            @if ($entry->tags->isNotEmpty())
                <div class="entry-tags">
                    @foreach ($entry->tags->take(3) as $tag)
                        <span class="entry-category">{{ $tag->category_name }}</span>
                    @endforeach
                    @if ($entry->tags->count() > 3)
                        <span class="entry-category entry-category--more">+{{ $entry->tags->count() - 3 }}</span>
                    @endif
                </div>
            @endif
            <h3 class="entry-heading"><a class="entry-link" href="{{ route('public.entry', $entry) }}">{{ $entry->title }}</a></h3>
            <p class="entry-byline">
                @if ($entry->user)
                    <a class="entry-author" href="{{ route('profile.index', ['id' => $entry->user_id]) }}">{{ $entry->user->username }}</a>
                @else
                    {{-- Autor eliminado: texto, no un link vacío --}}
                    <span>Usuario eliminado</span>
                @endif
                · <time datetime="{{ $entry->created_at->format('Y-m-d') }}">{{ $entry->created_at->locale('es')->translatedFormat('j M Y') }}</time>
            </p>
            {{-- Texto plano: la descripción es HTML de Quill y Str::limit podía cortar etiquetas --}}
            <p class="entry-excerpt">{{ Str::limit(strip_tags(preg_replace('/[\s\x{00A0}]+/u', ' ', $entry->description ?? '')), 150, '…', preserveWords: true) }}</p>
            <span class="entry-cta" aria-hidden="true">Leer artículo</span>
        </div>
    </article>
    @endforeach
</div>
