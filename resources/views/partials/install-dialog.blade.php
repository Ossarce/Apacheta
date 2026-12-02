{{-- Para los navegadores sin aviso de instalación propio. Los pasos los rellena initInstallApp (app.js). --}}
<dialog class="confirm-dialog install-dialog" data-install-dialog aria-labelledby="install-dialog-title" aria-describedby="install-dialog-text">
    <form method="dialog" class="confirm-dialog-body">
        <span class="material-symbols-rounded confirm-dialog-icon is-primary" aria-hidden="true">install_mobile</span>
        <h2 class="confirm-dialog-title" id="install-dialog-title">Instala Apacheta</h2>
        <p class="confirm-dialog-text" id="install-dialog-text" data-install-steps></p>
        <p class="confirm-dialog-text install-dialog-note">Queda en tu pantalla de inicio y se abre como una app, sin la barra del navegador.</p>
        <div class="confirm-dialog-actions">
            <button type="submit" value="ok" class="button-primary" autofocus>Entendido</button>
        </div>
    </form>
</dialog>
