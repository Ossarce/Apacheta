{{-- Acciones de edición comunitaria de un sector/zona: "Editar" (verificados), "Reportar"
     (todos menos moderación; ver community/partials/report-button) y "Eliminar" (moderadores, a la papelera).
     El borrado pide confirmación con el diálogo propio (data-confirm → initConfirmForms en app.js).
     Variables del reporte: $reportType, $reportId, $reportSubject. --}}
@if ($canEdit || $canDelete || isset($reportType))
    <div class="edit-actions">
        @if ($canEdit)
            <a class="button-outline button-small" href="{{ $editUrl }}">
                <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                {{ $editLabel }}
            </a>
        @endif
        @isset($reportType)
            @include('community.partials.report-button', ['type' => $reportType, 'id' => $reportId, 'subject' => $reportSubject])
        @endisset
        @if ($canDelete)
            <form method="POST" action="{{ $deleteUrl }}" data-confirm data-confirm-title="¿{{ $deleteLabel }}?"
                data-confirm-text="{{ $deleteMessage }}" data-confirm-action="{{ $deleteLabel }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="button-outline button-small button-outline--danger">
                    <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                    {{ $deleteLabel }}
                </button>
            </form>
            @include('partials.confirm-dialog')
        @endif
    </div>
@endif
