{{-- «Editar zona» → Fotos del topo: el único lugar donde se gestionan las fotos de una zona (la primera es su portada).
     Por foto: editar sus líneas, cambiar el orden, cambiar la foto o su descripción y eliminarla (TopoController).
     Recibe $spot, $zone y $topos (con lines_count). Las zonas antiguas sin topo muestran su foto anterior con el aviso. --}}
@php
    $canEditTopos = auth()->user()?->can('create', App\Models\Topo::class) ?? false;
    $editingTopoId = (int) old('topo_id');
@endphp

<section class="topo-photos" id="fotos" aria-labelledby="fotos-title">
    <h2 class="zone-form-section-title" id="fotos-title">Fotos del topo</h2>
    <p class="topo-photos-lead">
        Fotos limpias de la pared donde se dibujan las líneas. La primera es la portada de la zona.
    </p>

    @if ($topos->isEmpty() && $zone->image)
        {{-- Zona anterior al topo: su foto tiene las líneas dibujadas dentro y no se puede editar --}}
        <div class="topo-legacy">
            <img src="{{ $zone->legacyImageUrl() }}" alt="" width="800" height="600" loading="lazy">
            <div>
                <p class="topo-legacy-title">Foto antigua</p>
                <p>Tiene las líneas dibujadas dentro, así que no se pueden editar ni comentar por separado. Sube una foto limpia de la pared para crear el topo: la antigua dejará de mostrarse.</p>
            </div>
        </div>
    @endif

    <ol class="topo-photo-list">
        @foreach ($topos as $topo)
            @php
                $label = 'Foto ' . ($loop->iteration) . ($topo->caption ? ': ' . $topo->caption : '');
                $editUrl = route('topos.community.update', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $topo->id]);
                $hasErrors = $editingTopoId === $topo->id && $errors->hasAny(['topo.caption', 'topo.image']);
            @endphp
            <li class="topo-photo-card">
                <img class="topo-photo-thumb" src="{{ $topo->thumbUrl() }}" alt="" width="{{ $topo->width }}" height="{{ $topo->height }}" loading="lazy">

                <div class="topo-photo-body">
                    <p class="topo-photo-name">
                        {{ $label }}
                        @if ($loop->first)
                            <span class="topo-photo-badge">Portada</span>
                        @endif
                    </p>
                    <p class="topo-photo-meta">{{ $topo->lines_count }} {{ $topo->lines_count === 1 ? 'línea dibujada' : 'líneas dibujadas' }}</p>

                    <div class="topo-photo-actions">
                        <a class="button-outline button-small" href="{{ route('topos.community.edit', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $topo->id]) }}">
                            <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                            Editar líneas<span class="sr-only"> de la {{ Str::lower($label) }}</span>
                        </a>

                        @if ($topos->count() > 1)
                            @foreach (['up' => ['arrow_upward', 'Subir'], 'down' => ['arrow_downward', 'Bajar']] as $direction => [$icon, $text])
                                @php $disabled = ($direction === 'up' && $loop->parent->first) || ($direction === 'down' && $loop->parent->last); @endphp
                                <form method="POST" action="{{ route('topos.community.move', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $topo->id]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="direction" value="{{ $direction }}">
                                    <button type="submit" class="topo-tool" @disabled($disabled)
                                        aria-label="{{ $text }} la {{ Str::lower($label) }}" title="{{ $text }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">{{ $icon }}</span>
                                    </button>
                                </form>
                            @endforeach
                        @endif

                        <form method="POST" action="{{ route('topos.community.destroy', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $topo->id]) }}"
                            data-confirm data-confirm-title="¿Eliminar la {{ Str::lower($label) }}?"
                            data-confirm-text="La foto y sus líneas dejarán de verse en la zona (las vías no se borran). Queda en el historial y moderación la puede restaurar."
                            data-confirm-action="Eliminar foto">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="button-outline button-small button-outline--danger">
                                <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                Eliminar<span class="sr-only"> la {{ Str::lower($label) }}</span>
                            </button>
                        </form>
                    </div>

                    <details class="topo-photo-edit" @if ($hasErrors) open @endif>
                        <summary>
                            Cambiar foto o descripción
                            <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                        </summary>
                        <form method="POST" class="topo-photo-form" action="{{ $editUrl }}" enctype="multipart/form-data" novalidate data-submit-once>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="topo_id" value="{{ $topo->id }}">

                            @php
                                $captionId = "topo-{$topo->id}-caption";
                                $captionError = $hasErrors ? $errors->first('topo.caption') : null;
                            @endphp
                            <div class="field">
                                <label for="{{ $captionId }}">Descripción (opcional)</label>
                                <input id="{{ $captionId }}" name="topo[caption]" type="text" maxlength="120"
                                    value="{{ $hasErrors ? old('topo.caption') : $topo->caption }}"
                                    placeholder="Pared izquierda, bloque grande…"
                                    @if ($captionError) aria-invalid="true" aria-describedby="{{ $captionId }}-error" @endif>
                                @if ($captionError)
                                    <p class="field-error" id="{{ $captionId }}-error">
                                        <span class="material-symbols-rounded" aria-hidden="true">error</span>
                                        {{ $captionError }}
                                    </p>
                                @endif
                            </div>

                            @include('community.partials.image-field', [
                                'name' => 'topo.image',
                                'maxMb' => 10,
                                'fieldId' => "topo-{$topo->id}-image",
                                'label' => 'Reemplazar foto (opcional)',
                                'current' => null,
                                'required' => false,
                                'hint' => 'Usa el mismo encuadre: las líneas se mantienen en la misma posición relativa.',
                            ])

                            <button type="submit" class="button-outline" data-busy-text="Guardando…">Guardar foto</button>
                        </form>
                    </details>
                </div>
            </li>
        @endforeach

        @if ($canEditTopos)
            <li class="topo-photo-card topo-photo-add">
                <a class="topo-photo-add-link" href="{{ route('topos.community.create', ['spot' => $spot->id, 'zone' => $zone->id]) }}">
                    <span class="material-symbols-rounded" aria-hidden="true">add_photo_alternate</span>
                    {{ $topos->isEmpty() ? 'Crear el topo: subir una foto limpia' : 'Agregar otra foto' }}
                </a>
            </li>
        @endif
    </ol>

    @include('partials.confirm-dialog')
</section>
