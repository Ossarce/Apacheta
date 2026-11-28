{{-- Diálogo para reportar contenido (<dialog> nativo; estilos .report-dialog en scss/layout/_dialog.scss).
     Lo incluye community/partials/report-button (una vez por página) y lo abren los botones con
     data-report-url (initReportDialog en app.js): el JS rellena el action y el nombre del contenido.
     Si la validación falla, ReportController vuelve con los errores en el bag "report" y la sesión
     "report_dialog" (url + nombre): el diálogo se reabre solo con lo que se había escrito. --}}
@once
@php
    $reportErrors = $errors->getBag('report');
    $reopen = session('report_dialog');
@endphp
<dialog class="confirm-dialog report-dialog" data-report-dialog aria-labelledby="report-dialog-title"
    @if ($reopen) data-report-open @endif>
    <form method="POST" action="{{ $reopen['url'] ?? '' }}" class="report-dialog-body" data-report-form>
        @csrf
        <input type="hidden" name="subject" value="{{ $reopen['subject'] ?? '' }}" data-report-subject-input>

        <header class="report-dialog-head">
            <span class="material-symbols-rounded report-dialog-icon" aria-hidden="true">flag</span>
            <div>
                <h2 class="report-dialog-title" id="report-dialog-title">Reportar problema</h2>
                <p class="report-dialog-subject" data-report-subject>{{ $reopen['subject'] ?? '' }}</p>
            </div>
        </header>

        <fieldset class="report-reasons" @if ($reportErrors->has('reason')) aria-describedby="report-reason-error" @endif>
            <legend>¿Qué problema encontraste?</legend>
            <div class="report-reason-list">
                @foreach (App\Models\Report::REASONS as $reason)
                    <label class="report-reason">
                        <input type="radio" name="reason" value="{{ $reason }}" required
                            @checked($reopen && old('reason') === $reason)
                            @if ($reason === App\Models\Report::REASON_OTHER) data-report-other @endif>
                        <span>{{ $reason }}</span>
                    </label>
                @endforeach
            </div>
            @if ($reportErrors->has('reason'))
                <p class="field-error" id="report-reason-error">
                    <span class="material-symbols-rounded" aria-hidden="true">error</span>
                    {{ $reportErrors->first('reason') }}
                </p>
            @endif
        </fieldset>

        <div class="field">
            <label for="report-details">Detalles <span class="report-details-hint" data-report-details-hint>(opcional)</span></label>
            <textarea id="report-details" name="details" rows="3" maxlength="500" data-report-details
                placeholder="Cuéntanos qué está mal: el dato correcto, un enlace o por qué debe revisarse"
                aria-describedby="report-details-count{{ $reportErrors->has('details') ? ' report-details-error' : '' }}"
                @if ($reportErrors->has('details')) aria-invalid="true" @endif>{{ $reopen ? old('details') : '' }}</textarea>
            <div class="report-details-foot">
                @if ($reportErrors->has('details'))
                    <p class="field-error" id="report-details-error">
                        <span class="material-symbols-rounded" aria-hidden="true">error</span>
                        {{ $reportErrors->first('details') }}
                    </p>
                @endif
                <span class="field-hint" id="report-details-count" data-report-count>0/500</span>
            </div>
        </div>

        <p class="report-dialog-note">Lo revisará el equipo de moderación. Tu reporte no se muestra públicamente.</p>

        <div class="confirm-dialog-actions report-dialog-actions">
            <button type="button" class="button-outline" data-report-cancel>Cancelar</button>
            <button type="submit" class="button-primary">Enviar reporte</button>
        </div>
    </form>
</dialog>
@endonce
