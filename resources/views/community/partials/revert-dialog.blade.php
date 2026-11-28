{{-- Diálogo "Revertir cambio" (<dialog> nativo; initRevertDialog en app.js). Lo abren los botones [data-revert-open]
     de community/partials/revert-button: copia su <template> (un checkbox por campo + campos protegidos) y envía su
     form. Al menos un campo marcado para confirmar. @once: se incluye desde cada botón. --}}
@once
<dialog class="confirm-dialog report-dialog revert-dialog" data-revert-dialog aria-labelledby="revert-dialog-title">
    <form method="dialog" class="report-dialog-body">
        <header class="report-dialog-head">
            <span class="material-symbols-rounded report-dialog-icon" aria-hidden="true" data-revert-dialog-icon>undo</span>
            <div>
                <h2 class="report-dialog-title" id="revert-dialog-title" data-revert-dialog-title>¿Revertir este cambio?</h2>
                <p class="report-dialog-subject" data-revert-dialog-subject></p>
            </div>
        </header>

        <div class="revert-dialog-content" data-revert-dialog-content></div>

        <div class="confirm-dialog-actions report-dialog-actions">
            <button type="button" class="button-outline" data-revert-cancel>Cancelar</button>
            <button type="button" class="button-primary" data-revert-submit>Revertir</button>
        </div>
    </form>
</dialog>
@endonce
