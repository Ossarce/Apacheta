{{-- Encuadre del avatar antes de subirlo (resources/js/profile/avatar-cropper.js). La persona arrastra la foto y
     ajusta el zoom dentro del círculo; se sube solo el cuadrado elegido (~800 px), recortado en el navegador.
     Sin JS no aparece: la foto se sube completa y el servidor la recorta al centro (ImageUploader::store). --}}
<dialog class="confirm-dialog crop-dialog" data-crop-dialog aria-labelledby="crop-dialog-title" aria-describedby="crop-dialog-text">
    <form method="dialog" class="crop-dialog-body">
        <h2 class="confirm-dialog-title" id="crop-dialog-title">Ajusta tu foto</h2>
        <p class="crop-dialog-text" id="crop-dialog-text">
            Arrastra para elegir qué parte se ve y usa el zoom para acercar. Con teclado: flechas para mover, + y − para el zoom.
        </p>

        <div class="crop-stage" data-crop-stage tabindex="0" role="img"
            aria-label="Encuadre de la foto de perfil" aria-describedby="crop-dialog-text">
            <canvas class="crop-canvas" data-crop-canvas></canvas>
            <span class="crop-loading" data-crop-loading>Cargando foto…</span>
        </div>

        <div class="crop-zoom">
            <span class="material-symbols-rounded" aria-hidden="true">zoom_out</span>
            <label for="crop-zoom" class="sr-only">Zoom</label>
            <input type="range" id="crop-zoom" min="1" max="4" step="0.01" value="1" data-crop-zoom>
            <span class="material-symbols-rounded" aria-hidden="true">zoom_in</span>
        </div>

        <p class="field-error crop-error" data-crop-error hidden>
            <span class="material-symbols-rounded" aria-hidden="true">error</span>
            <span data-crop-error-text></span>
        </p>

        <div class="confirm-dialog-actions">
            <button type="submit" value="confirm" class="button-primary" data-crop-accept disabled>Usar esta foto</button>
            <button type="submit" value="cancel" class="button-outline">Cancelar</button>
        </div>
    </form>
</dialog>
