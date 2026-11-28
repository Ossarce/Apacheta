{{-- Diálogo de confirmación propio (<dialog> nativo: foco atrapado, Escape y backdrop incluidos).
     Lo abren initCommentDelete y initConfirmForms (app.js), que rellenan título, texto y botón. @once: se incluye desde varios lugares. Estilos en scss/layout/_dialog.scss --}}
@once
<dialog class="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-text">
    <form method="dialog" class="confirm-dialog-body">
        <span class="material-symbols-rounded confirm-dialog-icon" aria-hidden="true">delete</span>
        <h2 class="confirm-dialog-title" id="confirm-dialog-title" data-confirm-title>¿Eliminar?</h2>
        <p class="confirm-dialog-text" id="confirm-dialog-text" data-confirm-text>No podrás deshacer esta acción.</p>
        <div class="confirm-dialog-actions">
            <button type="submit" value="confirm" class="button-danger" data-confirm-accept>Eliminar</button>
            <button type="submit" value="cancel" class="button-outline" autofocus>Cancelar</button>
        </div>
    </form>
</dialog>
@endonce
