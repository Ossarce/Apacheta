# ADR-004: Imágenes procesadas con Intervention Image y almacenadas en Cloudflare R2

**Status:** Accepted  
**Date:** 2024-10-25  
**Deciders:** Esteban (Ossarce)  
**Technical Story:** Commits `695d20e` (Intervention Image), `c7bc94b` (S3/R2), `949574d`…`868c8fe` (migración de `public` a `s3`)  
**Tags:** almacenamiento, imágenes, infraestructura

> ADR retroactivo, escrito el 2026-10-05 a partir del código y de los commits.

> **Actualización 2026-11-16:** la decisión sigue vigente, con cambios en la implementación:
> - Las fotos de sectores, zonas y artículos se suben con `App\Support\ImageUploader::store()`. Hace el recorte 800×600 y el JPG de calidad 82, con nombre `Str::random(40).'.jpg'` (ya no md5). Los prefijos son `images/spots/`, `images/spots/zones/` e `images/blog/`.
> - **Sectores y zonas:** al reemplazar una foto no se borra la anterior, porque el historial de cambios guarda el nombre viejo y *revertir* la recupera. Por eso el punto de *Validation* sobre borrar el archivo anterior ya no aplica a ellas. Hoy tampoco se borran al eliminar el registro, así que esos archivos quedan en R2. <!-- TODO: decidir si limpiarlos al vaciar la papelera -->
> - **Artículos del blog:** sin historial, así que la foto anterior se borra al reemplazarla y al eliminar el artículo (`Blog\EntryController`).
> - Los avatares siguen en `images/profiles/avatars/`, procesados en `ProfileController`, y ahí sí se borra el anterior.
>
> **Actualización 2026-11-18 (WebP):** todas las subidas se guardan en **WebP** (calidad 80; la foto grande del topo, 85): ~15–30 % menos que JPEG a la misma calidad. Las portadas de sector y blog pasan a 1600×1200 (recorte 4:3, sin agrandar fotos más chicas) más una versión liviana de 800×600 con el mismo nombre y `-sm` (`ImageUploader::storeCover`, `ImageUploader::cover()` arma `src`/`srcset`). Los avatares, 400×400 en WebP. Las fotos antiguas en JPEG siguen funcionando con su nombre, sin versión liviana. El driver GD no copia el EXIF al recomprimir, así que el GPS de las fotos del teléfono no se publica.
>
> **Actualización 2026-11-18 (avatar con encuadre):** al elegir la foto de perfil se abre un diálogo (`profile/partials/avatar-crop-dialog`, `resources/js/profile/avatar-cropper.js`) donde la persona la mueve y la acerca dentro de un círculo. El recorte se hace en el navegador (canvas) y se sube solo ese cuadrado de ~800 px, así que sube rápido con poca señal y ya no choca con el límite de peso. El servidor lo reduce a 400 px en WebP. Sin JS, la foto se sube completa y se recorta al centro, como antes. El encuadre se calcula como datos (x, y, tamaño): reencuadrar después sin volver a elegir la foto solo requeriría enviar el original y esos datos.
>
> **Actualización 2026-11-18 (topo, ver ADR-006):** las fotos de zona pasan a ser fotos de topo, en `images/spots/zones/topos/`. Se guardan sin recorte, con el lado mayor de 2400 px como máximo (`ImageUploader::storeTopo`), más una versión liviana `-sm` de 1200 px que la página sirve con `srcset`. La portada de la zona sale de la primera foto del topo; `zones.image` (nullable) solo queda en zonas antiguas sin topo. `php artisan topos:small-images` crea la versión liviana de las fotos que no la tienen.
> - Las líneas (boulders y vías) ya no tienen foto en los formularios comunitarios.

---

## Context

### Problem Statement
Spots, zonas, boulders, vías, entradas del blog y avatares llevan imágenes subidas por usuarios. Guardarlas en el disco local (`storage/app/public`) del hosting compartido tiene varios problemas:
- consume la cuota del hosting,
- complica respaldos y cambios de servidor,
- las imágenes llegan con tamaños y formatos arbitrarios.

### Technical Context
- Laravel Flysystem soporta S3 vía `league/flysystem-aws-s3-v3`.
- Cloudflare R2 es compatible con S3.
- Intervention Image 3 (`intervention/image-laravel`) permite redimensionar y recodificar las imágenes.

---

## Decision Drivers

### Must Have
- Las imágenes deben vivir fuera del servidor de la app.
- Tamaño y formato homogéneos para que la UI sea consistente.
- Costo bajo.

### Should Have
- Usar la API estándar de `Storage` para poder cambiar de proveedor.

---

## Considered Options

### Option 1: Cloudflare R2 vía disco `s3` + normalización con Intervention Image ✅
**Pros:**
- ✅ Sin costo de egreso en R2 y plan gratuito generoso.
- ✅ API S3 estándar: cambiar a AWS S3 u otro proveedor compatible es solo configuración.
- ✅ Todas las imágenes quedan en 800×600 JPG (`cover`) con nombre aleatorio (md5).

**Cons:**
- ❌ El desarrollo local también requiere credenciales R2, porque los controladores usan `Storage::disk('s3')` explícitamente.
- ❌ La URL pública de R2 está duplicada en `.env` (`AWS_URL`) y en SCSS (`$s3-url`).

### Option 2: Disco local `public` del hosting
**Pros:**
- ✅ Cero configuración.

**Cons:**
- ❌ Consume cuota del hosting y ata los archivos al servidor.

### Option 3: AWS S3
**Cons:**
- ❌ Cobra el egreso. Sin ventaja funcional sobre R2 para este caso.

---

## Decision Outcome

### Chosen Option
**"Option 1: R2 + Intervention Image"**

### Rationale
Saca los binarios del hosting a un costo prácticamente nulo y estandariza las imágenes al subirlas. Las imágenes estáticas del sitio (logos, 404) quedan en `public/images/base` porque nunca cambian (commits `1d218d2`, `36ce803`).

### Accepted Tradeoffs
- Dependencia de un servicio externo para mostrar contenido.
- Todas las imágenes salen recortadas a 4:3, con posible pérdida de bordes.

---

## Consequences

### Positive Consequences
- La BD guarda solo el nombre de archivo. La URL se arma con `Storage::disk('s3')->url('images/<ruta>/'.$nombre)`.
- Estructura de prefijos clara: `images/spots/`, `images/spots/zones/`, `images/spots/zones/boulders/`, `images/spots/zones/routes/`, `images/blog/`, `images/profiles/avatars/`.

### Negative Consequences
- El código de subida (leer → `cover(800,600)` → `encode` → `put`) está duplicado en varios controladores. Candidato a extraerse a un servicio.
- `FILESYSTEM_DISK` no tiene efecto real sobre estas subidas.

---

## Validation & Monitoring
- Al reemplazar o borrar un registro, verificar que se elimina el archivo anterior en R2 (`Storage::disk('s3')->delete(...)`, `Boulder::deleteImage()`).
- <!-- TODO: definir respaldo/lifecycle del bucket R2 -->

### Rollback Plan
Cambiar las credenciales `AWS_*` a otro proveedor compatible con S3 y copiar el bucket. Para volver a disco local habría que reemplazar `disk('s3')` en los controladores y vistas.

---

## Related Decisions
- [ADR-001](ADR-001-monolito-laravel-blade.md): monolito en hosting compartido.

### Future Decisions Needed
- Extraer un `ImageUploadService` y usar un disco configurable (`config('filesystems.default')` o un disco `images`).
- Servir variantes (miniaturas, WebP).

---

## References
- [Cloudflare R2](https://developers.cloudflare.com/r2/)
- [Laravel File Storage - S3](https://laravel.com/docs/11.x/filesystem#amazon-s3-compatible-filesystems)
- [Intervention Image 3](https://image.intervention.io/v3)

---

## Decision History

| Date | Status | Author | Changes |
|------|--------|--------|---------|
| 2024-10-11 | Accepted | Esteban | Integración de Intervention Image |
| 2024-10-25 | Accepted | Esteban | Almacenamiento en S3/R2 |
| 2024-11-23 | Accepted | Esteban | Todos los modelos migrados de `public` a `s3` |
| 2026-10-05 | Accepted | Esteban | ADR documentado retroactivamente |
