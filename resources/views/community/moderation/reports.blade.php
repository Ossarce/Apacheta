{{-- Bandeja de reportes (ModerationController@reports).
     Pendientes: una tarjeta por contenido ($groups, con ->reports) y sus acciones.
     Resueltos/descartados: una tarjeta por reporte ($reports) con quién lo cerró, la nota y "Reabrir". --}}
@extends('community.moderation.layout')

@section('moderation')
@php
    $when = fn ($date) => $date
        ? '<time datetime="' . $date->toIso8601String() . '" title="' . e($date->locale('es')->translatedFormat('j \d\e F, Y H:i')) . '">' . e($date->locale('es')->diffForHumans()) . '</time>'
        : '';
@endphp

<nav class="blog-tags moderation-filters" aria-label="Filtrar reportes por estado">
    <ul>
        @foreach (App\Models\Report::STATUSES as $key => $label)
            <li>
                <a href="{{ route('moderation.reports', $key === 'pendiente' ? [] : ['estado' => $key]) }}"
                    @class(['blog-tag', 'is-active' => $status === $key]) @if ($status === $key) aria-current="true" @endif>
                    {{ $label }}
                    <span class="blog-tag-count" aria-hidden="true">{{ $counts[$key] }}</span>
                    <span class="sr-only">, {{ $counts[$key] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>

@if ($status === 'pendiente')
    @if ($groups->isEmpty())
        <div class="moderation-empty">
            <span class="material-symbols-rounded" aria-hidden="true">task_alt</span>
            <p>No hay reportes pendientes. Todo al día.</p>
        </div>
    @else
        <ol class="moderation-list">
            @foreach ($groups as $group)
                @php
                    $first = $group->reports->first();
                    $type = $group->reportable_type;
                    $subject = $first?->reportable;
                    $isLive = $first?->subjectIsLive();
                    $url = $first?->subjectUrl();
                    $editUrl = $first?->subjectEditUrl();
                    $reasons = $group->reports->countBy('reason')->sortDesc();
                    $total = (int) $group->total;
                    $titleId = "report-{$type}-{$group->reportable_id}";
                @endphp
                <li>
                    <article class="moderation-card" aria-labelledby="{{ $titleId }}">
                        <header class="moderation-card-head">
                            <p class="moderation-type">{{ App\Models\Report::subjectLabelFor($type) }}</p>
                            <h2 class="moderation-card-title" id="{{ $titleId }}">
                                @php
                                    // En comentarios el texto va citado abajo: el título dice de quién es
                                    $title = $type === 'comment' && $subject
                                        ? 'Comentario de ' . ($subject->user?->username ?? 'usuario eliminado')
                                        : ($first?->subjectName() ?? 'Contenido eliminado');
                                @endphp
                                @if ($url)
                                    <a href="{{ $url }}">{{ $title }}</a>
                                @else
                                    {{ $title }}
                                @endif
                            </h2>
                            <p class="moderation-card-meta">
                                <strong>{{ $total }} {{ $total === 1 ? 'reporte' : 'reportes' }}</strong>
                                · último {!! $when($first?->created_at) !!}
                                @if (! $isLive)
                                    · <span class="moderation-flag">Ya no está publicado</span>
                                @endif
                            </p>
                        </header>

                        @if ($type === 'comment' && $subject)
                            <blockquote class="moderation-quote"><p>{{ $subject->comment }}</p></blockquote>
                        @elseif ($type === 'activity' && $subject && $subject->changeSet())
                            <dl class="moderation-changes">
                                @foreach (array_slice($subject->changeSet(), 0, 4, true) as $field => $values)
                                    @php [$old, $new] = is_array($values) ? $values + [null, null] : [null, $values]; @endphp
                                    <div>
                                        <dt>{{ $subject->fieldLabel($field) }}</dt>
                                        <dd>
                                            @if ($subject->isOpaque($field))
                                                modificada
                                            @else
                                                @if ($subject->event === 'updated')<del>{{ $subject->displayValue($field, $old) }}</del> → @endif
                                                <ins>{{ $subject->displayValue($field, $new) }}</ins>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                            <p class="moderation-card-meta">Cambio de {{ $subject->user?->username ?? 'usuario eliminado' }} {!! $when($subject->created_at) !!}</p>
                        @endif

                        <ul class="moderation-reasons" aria-label="Motivos">
                            @foreach ($reasons as $reason => $count)
                                <li>{{ $reason }}@if ($count > 1) <span>×{{ $count }}</span>@endif</li>
                            @endforeach
                        </ul>

                        <details class="moderation-reporters" @if ($total === 1) open @endif>
                            <summary>{{ $total === 1 ? 'Ver el reporte' : "Ver los {$total} reportes" }}</summary>
                            <ol>
                                @foreach ($group->reports as $report)
                                    <li>
                                        <p class="moderation-reporter">
                                            @if ($report->user)
                                                <a href="{{ route('profile.index', $report->user->id) }}">{{ $report->user->username }}</a>
                                            @else
                                                <span>Usuario eliminado</span>
                                            @endif
                                            · {{ $report->reason }} · {!! $when($report->created_at) !!}
                                        </p>
                                        @if ($report->details)
                                            <p class="moderation-details">{{ $report->details }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </details>

                        <div class="moderation-actions">
                            @if ($editUrl)
                                <a class="button-outline button-small" href="{{ $editUrl }}" target="_blank" rel="noopener">
                                    <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    Editar
                                    <span class="sr-only">(abre en otra pestaña)</span>
                                </a>
                            @endif

                            @if ($type === 'activity' && $subject?->isRevertible())
                                @include('community.partials.revert-button', [
                                    'activity' => $subject,
                                    'action' => route('moderation.reports.revert', $subject->id),
                                    'variant' => 'button',
                                ])
                            @endif

                            @if ($type === 'activity' && $subject?->user && $subject->user_id !== Auth::id())
                                <a class="button-outline button-small" href="{{ route('profile.contributions', $subject->user_id) }}">
                                    <span class="material-symbols-rounded" aria-hidden="true">history</span>
                                    Ver aportes de {{ $subject->user->username }}
                                </a>
                            @endif

                            {{-- Artículo del blog: sin papelera; eliminar es definitivo y lo dice la confirmación --}}
                            @if ($type === 'entry' && $subject && Auth::user()->can('delete', $subject))
                                <form method="POST" action="{{ route('moderation.reports.entry.delete', $subject->id) }}"
                                    data-confirm data-confirm-title="¿Eliminar este artículo?"
                                    data-confirm-text="Se borran el artículo, su imagen y sus comentarios, y {{ $total === 1 ? 'el reporte queda resuelto' : "los {$total} reportes quedan resueltos" }}. No se puede deshacer."
                                    data-confirm-action="Eliminar artículo">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button-outline button-small button-outline--danger">
                                        <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        Eliminar artículo
                                    </button>
                                </form>
                            @endif

                            @if ($isLive && in_array($type, App\Models\Report::TRASHABLE, true))
                                <form method="POST" action="{{ route('moderation.reports.trash', ['type' => $type, 'id' => $group->reportable_id]) }}"
                                    data-confirm data-confirm-title="¿Enviar a la papelera?"
                                    data-confirm-text="Dejará de verse en el sitio y {{ $total === 1 ? 'el reporte queda resuelto' : "los {$total} reportes quedan resueltos" }}. Podrás restaurarlo desde la papelera."
                                    data-confirm-action="Enviar a la papelera">
                                    @csrf
                                    <button type="submit" class="button-outline button-small button-outline--danger">
                                        <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        {{ $type === 'comment' ? 'Eliminar comentario' : 'Enviar a la papelera' }}
                                    </button>
                                </form>
                            @endif
                        </div>

                        {{-- Cerrar sin tocar el contenido (p. ej. ya se corrigió editando, o el reporte no aplica) --}}
                        <details class="moderation-close">
                            <summary class="button-outline button-small">
                                <span class="material-symbols-rounded" aria-hidden="true">check</span>
                                Cerrar {{ $total === 1 ? 'reporte' : 'reportes' }}
                            </summary>
                            <form method="POST" action="{{ route('moderation.reports.close', ['type' => $type, 'id' => $group->reportable_id]) }}" class="moderation-close-form">
                                @csrf
                                @method('PATCH')
                                <div class="field">
                                    <label for="note-{{ $titleId }}">Nota (opcional)</label>
                                    <textarea id="note-{{ $titleId }}" name="note" rows="2" maxlength="500"
                                        placeholder="Qué hiciste o por qué no aplica. Solo la ve el equipo de moderación."></textarea>
                                </div>
                                <div class="moderation-close-actions">
                                    <button type="submit" name="status" value="descartado" class="button-outline">Descartar</button>
                                    <button type="submit" name="status" value="resuelto" class="button-primary">Marcar como resuelto</button>
                                </div>
                            </form>
                        </details>
                    </article>
                </li>
            @endforeach
        </ol>

        <x-pagination :items="$groups" />
    @endif
@else
    @if ($reports->isEmpty())
        <div class="moderation-empty">
            <span class="material-symbols-rounded" aria-hidden="true">inbox</span>
            <p>No hay reportes {{ $status }}s.</p>
        </div>
    @else
        <ol class="moderation-list">
            @foreach ($reports as $report)
                @php $url = $report->subjectUrl(); @endphp
                <li>
                    <article class="moderation-card moderation-card--closed">
                        <header class="moderation-card-head">
                            <p class="moderation-type">{{ $report->subjectLabel() }}</p>
                            <h2 class="moderation-card-title">
                                @if ($url)
                                    <a href="{{ $url }}">{{ $report->subjectName() }}</a>
                                @else
                                    {{ $report->subjectName() }}
                                @endif
                            </h2>
                            <p class="moderation-card-meta">
                                {{ $report->reason }} · reportado por {{ $report->user?->username ?? 'usuario eliminado' }} {!! $when($report->created_at) !!}
                            </p>
                        </header>
                        @if ($report->details)
                            <p class="moderation-details">{{ $report->details }}</p>
                        @endif
                        <p class="moderation-resolution">
                            <span @class(['moderation-status', 'is-dismissed' => $report->status === 'descartado'])>{{ ucfirst($report->status) }}</span>
                            por {{ $report->resolver?->username ?? 'el sistema' }} {!! $when($report->resolved_at) !!}
                        </p>
                        @if ($report->resolution_note)
                            <p class="moderation-note">{{ $report->resolution_note }}</p>
                        @endif
                        <form method="POST" action="{{ route('moderation.reports.reopen', $report) }}" class="moderation-actions">
                            @csrf
                            <button type="submit" class="comment-action">
                                <span class="material-symbols-rounded" aria-hidden="true">undo</span>
                                Reabrir
                            </button>
                        </form>
                    </article>
                </li>
            @endforeach
        </ol>

        <x-pagination :items="$reports" />
    @endif
@endif
@endsection
