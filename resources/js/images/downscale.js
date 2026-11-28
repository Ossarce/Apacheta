// Fotos en el navegador antes de subirlas: así el servidor (1 GB) no decodifica fotos de 48 MP y en la roca, con
// poca señal, se sube ~1 MB en vez de 10. Lo usan el campo de foto (initImagePreview) y el recorte del avatar.

const QUALITY = 0.9;

// Más de esto se reencoda aunque no haya que achicarla (p. ej. un PNG pesado de 2000 px)
const REENCODE_ABOVE_BYTES = 2.5 * 1024 * 1024;

/**
 * Canvas → Blob en WebP si el navegador sabe generarlo (Safari antiguo devuelve PNG); si no, JPEG.
 * @returns {Promise<Blob|null>}
 */
export async function encodeCanvas(canvas, quality = QUALITY) {
    let blob = await new Promise((done) => canvas.toBlob(done, 'image/webp', quality));
    if (!blob || blob.type !== 'image/webp') {
        blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', quality));
    }
    return blob;
}

/**
 * Achica la foto a maxSide px en su lado mayor (sin recortar) y la devuelve como File WebP/JPEG.
 * Devuelve el archivo original si ya es chica y liviana, o si el navegador no puede procesarla
 * (el servidor la valida y la procesa igual).
 * sourceWidth/sourceHeight: tamaño de la foto elegida (para avisar si es chica).
 * @returns {Promise<{file: File, width: number, height: number, sourceWidth: number, sourceHeight: number, changed: boolean}>}
 */
export async function downscaleImage(file, maxSide = 2400) {
    const url = URL.createObjectURL(file);
    try {
        // <img> aplica la orientación EXIF de las fotos del teléfono al dibujarla
        const img = new Image();
        img.decoding = 'async';
        img.src = url;
        await img.decode();

        const width = img.naturalWidth;
        const height = img.naturalHeight;
        const longest = Math.max(width, height);
        const source = { sourceWidth: width, sourceHeight: height };
        if (longest <= maxSide && file.size <= REENCODE_ABOVE_BYTES) {
            return { file, width, height, ...source, changed: false };
        }

        const ratio = Math.min(1, maxSide / longest);
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        const blob = await encodeCanvas(canvas);
        // Si por algún motivo pesa más que la original, se sube la original
        if (!blob || blob.size >= file.size) {
            return { file, width, height, ...source, changed: false };
        }

        const base = file.name.replace(/\.[^.]+$/, '') || 'foto';
        const extension = blob.type === 'image/webp' ? 'webp' : 'jpg';
        const reduced = new File([blob], `${base}.${extension}`, { type: blob.type, lastModified: Date.now() });

        return { file: reduced, width: canvas.width, height: canvas.height, ...source, changed: true };
    } catch {
        return { file, width: 0, height: 0, sourceWidth: 0, sourceHeight: 0, changed: false };
    } finally {
        URL.revokeObjectURL(url);
    }
}
