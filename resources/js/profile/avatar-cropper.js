// Encuadre del avatar en el navegador (profile/partials/avatar-crop-dialog). La persona mueve y acerca la foto dentro
// de un círculo; se recorta en un <canvas> y se sube solo ese cuadrado (~800 px, WebP o JPEG). Así sube rápido
// con poca señal y ya no choca con el límite de peso. El servidor igual lo reduce a 400 px y lo pasa a WebP.
//
// El encuadre se calcula como datos (crop: x, y, size en px de la foto): si algún día se quiere reencuadrar sin
// volver a elegir la foto, basta con enviar el original y esos datos en vez del canvas.

const OUTPUT_SIZE = 800;     // lado del cuadrado que se sube
const MAX_SOURCE_SIDE = 4096; // fotos más grandes se reducen al cargarlas (memoria en teléfonos de gama baja)
const MAX_ZOOM = 4;
const KEY_STEP = 8;          // px de pantalla por flecha (×5 con Mayús)

/**
 * Abre el diálogo con la foto. Resuelve con { blob, url } (el cuadrado recortado y su URL para la vista previa)
 * o con null si se canceló o la foto no se pudo leer.
 */
export function cropAvatar(dialog, file) {
    return new Promise((resolve) => {
        const stage = dialog.querySelector('[data-crop-stage]');
        const canvas = dialog.querySelector('[data-crop-canvas]');
        const zoomInput = dialog.querySelector('[data-crop-zoom]');
        const accept = dialog.querySelector('[data-crop-accept]');
        const loading = dialog.querySelector('[data-crop-loading]');
        const errorBox = dialog.querySelector('[data-crop-error]');
        const errorText = dialog.querySelector('[data-crop-error-text]');
        const ctx = canvas.getContext('2d');

        let source = null;           // imagen (o canvas reducido) ya orientada
        let dims = { w: 0, h: 0 };   // su tamaño en px (naturalWidth en <img>, width en <canvas>)
        let stageSize = 0;           // lado del recuadro en px CSS
        let baseScale = 1;           // escala que hace que la foto cubra el recuadro (zoom 1)
        let zoom = 1;
        let offset = { x: 0, y: 0 }; // desplazamiento del centro de la foto respecto del centro del recuadro (px CSS)
        const pointers = new Map();
        let gesture = null;
        let objectUrl = URL.createObjectURL(file);

        const scale = () => baseScale * zoom;

        function showError(message) {
            errorText.textContent = message;
            errorBox.hidden = false;
            loading.hidden = true;
            accept.disabled = true;
        }

        // La foto siempre cubre el recuadro: no puede quedar un borde vacío dentro del círculo
        function clampOffset() {
            const w = dims.w * scale();
            const h = dims.h * scale();
            const maxX = (w - stageSize) / 2;
            const maxY = (h - stageSize) / 2;
            offset.x = Math.max(-maxX, Math.min(maxX, offset.x));
            offset.y = Math.max(-maxY, Math.min(maxY, offset.y));
        }

        function draw() {
            if (!source) return;
            const dpr = window.devicePixelRatio || 1;
            const size = Math.round(stageSize * dpr);
            if (canvas.width !== size) {
                canvas.width = size;
                canvas.height = size;
            }
            const s = scale() * dpr;
            const w = dims.w * s;
            const h = dims.h * s;
            ctx.clearRect(0, 0, size, size);
            ctx.imageSmoothingQuality = 'high';
            ctx.drawImage(source, size / 2 + offset.x * dpr - w / 2, size / 2 + offset.y * dpr - h / 2, w, h);
        }

        // Encuadre elegido, en px de la foto (la parte visible del recuadro)
        function crop() {
            const s = scale();
            const size = stageSize / s;
            return {
                x: dims.w / 2 - offset.x / s - size / 2,
                y: dims.h / 2 - offset.y / s - size / 2,
                size,
            };
        }

        function setZoom(next, anchor = null) {
            const previous = scale();
            zoom = Math.max(1, Math.min(MAX_ZOOM, next));
            // Acercar sobre el punto bajo el dedo o el mouse (o el centro), no sobre la esquina
            if (anchor) {
                const ratio = scale() / previous;
                offset.x = anchor.x - (anchor.x - offset.x) * ratio;
                offset.y = anchor.y - (anchor.y - offset.y) * ratio;
            } else {
                offset.x *= scale() / previous;
                offset.y *= scale() / previous;
            }
            zoomInput.value = String(zoom);
            clampOffset();
            draw();
        }

        // Punto del evento relativo al centro del recuadro
        function fromCenter(event) {
            const rect = stage.getBoundingClientRect();
            return { x: event.clientX - rect.left - rect.width / 2, y: event.clientY - rect.top - rect.height / 2 };
        }

        function layout() {
            stageSize = stage.getBoundingClientRect().width;
            if (!source || !stageSize) return;
            baseScale = stageSize / Math.min(dims.w, dims.h);
            clampOffset();
            draw();
        }

        // --- Gestos: arrastrar para mover, dos dedos o rueda para el zoom ---
        function onPointerDown(event) {
            if (!source) return;
            stage.setPointerCapture(event.pointerId);
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
            if (pointers.size === 2) {
                const [a, b] = [...pointers.values()];
                gesture = { type: 'pinch', distance: Math.hypot(a.x - b.x, a.y - b.y), zoom };
            } else {
                gesture = { type: 'pan', x: event.clientX, y: event.clientY, offset: { ...offset } };
            }
        }

        function onPointerMove(event) {
            if (!pointers.has(event.pointerId) || !gesture) return;
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
            if (gesture.type === 'pinch' && pointers.size === 2) {
                const [a, b] = [...pointers.values()];
                const rect = stage.getBoundingClientRect();
                const mid = { x: (a.x + b.x) / 2 - rect.left - rect.width / 2, y: (a.y + b.y) / 2 - rect.top - rect.height / 2 };
                setZoom(gesture.zoom * Math.hypot(a.x - b.x, a.y - b.y) / gesture.distance, mid);
            } else if (gesture.type === 'pan') {
                offset = { x: gesture.offset.x + event.clientX - gesture.x, y: gesture.offset.y + event.clientY - gesture.y };
                clampOffset();
                draw();
            }
        }

        function onPointerUp(event) {
            pointers.delete(event.pointerId);
            if (pointers.size === 0) {
                gesture = null;
            } else if (pointers.size === 1) {
                // Quedó un dedo: sigue moviendo desde donde está
                const [p] = [...pointers.values()];
                gesture = { type: 'pan', x: p.x, y: p.y, offset: { ...offset } };
            }
        }

        function onWheel(event) {
            event.preventDefault(); // dentro del diálogo la rueda es zoom
            setZoom(zoom * (event.deltaY > 0 ? 1 / 1.1 : 1.1), fromCenter(event));
        }

        function onKeyDown(event) {
            if (!source) return;
            const step = KEY_STEP * (event.shiftKey ? 5 : 1);
            const moves = { ArrowLeft: [step, 0], ArrowRight: [-step, 0], ArrowUp: [0, step], ArrowDown: [0, -step] };
            if (moves[event.key]) {
                // Las flechas mueven el encuadre (la ventana), así que la foto va al revés
                event.preventDefault();
                offset.x += moves[event.key][0];
                offset.y += moves[event.key][1];
                clampOffset();
                draw();
            } else if (event.key === '+' || event.key === '=') {
                event.preventDefault();
                setZoom(zoom * 1.1);
            } else if (event.key === '-' || event.key === '_') {
                event.preventDefault();
                setZoom(zoom / 1.1);
            } else if (event.key === '0') {
                event.preventDefault();
                offset = { x: 0, y: 0 };
                setZoom(1);
            }
        }

        const onZoomInput = () => setZoom(Number(zoomInput.value));

        // --- Resultado: el cuadrado elegido, a OUTPUT_SIZE (o menos si la foto es chica) ---
        async function exportCrop() {
            const { x, y, size } = crop();
            const out = Math.min(OUTPUT_SIZE, Math.round(size));
            const output = document.createElement('canvas');
            output.width = out;
            output.height = out;
            const outCtx = output.getContext('2d');
            outCtx.imageSmoothingQuality = 'high';
            outCtx.drawImage(source, x, y, size, size, 0, 0, out, out);

            // WebP si el navegador sabe generarlo (Safari antiguo devuelve PNG): si no, JPEG
            let blob = await new Promise((done) => output.toBlob(done, 'image/webp', 0.9));
            if (!blob || blob.type !== 'image/webp') {
                blob = await new Promise((done) => output.toBlob(done, 'image/jpeg', 0.9));
            }
            return blob;
        }

        function cleanup() {
            stage.removeEventListener('pointerdown', onPointerDown);
            stage.removeEventListener('pointermove', onPointerMove);
            stage.removeEventListener('pointerup', onPointerUp);
            stage.removeEventListener('pointercancel', onPointerUp);
            stage.removeEventListener('wheel', onWheel);
            stage.removeEventListener('keydown', onKeyDown);
            zoomInput.removeEventListener('input', onZoomInput);
            window.removeEventListener('resize', layout);
            dialog.removeEventListener('close', onClose);
            URL.revokeObjectURL(objectUrl);
            source = null;
        }

        async function onClose() {
            const confirmed = dialog.returnValue === 'confirm' && source;
            let result = null;
            if (confirmed) {
                const blob = await exportCrop();
                result = blob ? { blob, url: URL.createObjectURL(blob) } : null;
            }
            cleanup();
            resolve(result);
        }

        stage.addEventListener('pointerdown', onPointerDown);
        stage.addEventListener('pointermove', onPointerMove);
        stage.addEventListener('pointerup', onPointerUp);
        stage.addEventListener('pointercancel', onPointerUp);
        stage.addEventListener('wheel', onWheel, { passive: false });
        stage.addEventListener('keydown', onKeyDown);
        zoomInput.addEventListener('input', onZoomInput);
        window.addEventListener('resize', layout);
        dialog.addEventListener('close', onClose);

        // Estado inicial
        errorBox.hidden = true;
        loading.hidden = false;
        accept.disabled = true;
        zoomInput.value = '1';
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        dialog.returnValue = '';
        dialog.showModal();
        stage.focus();

        // Cargar la foto: <img> ya aplica la orientación EXIF de las fotos del teléfono
        const img = new Image();
        img.decoding = 'async';
        img.src = objectUrl;
        img.decode()
            .then(() => {
                source = img;
                dims = { w: img.naturalWidth, h: img.naturalHeight };
                const longest = Math.max(dims.w, dims.h);
                if (longest > MAX_SOURCE_SIDE) {
                    const ratio = MAX_SOURCE_SIDE / longest;
                    const reduced = document.createElement('canvas');
                    reduced.width = Math.round(img.naturalWidth * ratio);
                    reduced.height = Math.round(img.naturalHeight * ratio);
                    reduced.getContext('2d').drawImage(img, 0, 0, reduced.width, reduced.height);
                    source = reduced;
                    dims = { w: reduced.width, h: reduced.height };
                }
                loading.hidden = true;
                accept.disabled = false;
                zoom = 1;
                offset = { x: 0, y: 0 };
                layout();
            })
            .catch(() => showError('No pudimos leer esta foto. Prueba con otra en PNG, JPG o WEBP.'));
    });
}
