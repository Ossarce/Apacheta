# Intención: de la v1 a la marcha blanca y al modo sin conexión

Acordada el 2026-11-28. Actualizada el mismo día: hosting en DOM Cloud Lite y conflictos al sincronizar.

| | |
|---|---|
| **Resultado** | Apacheta en Postgres, publicada en DOM Cloud (plan Lite) con deploy automático en cada push, para una marcha blanca de unos 10 amigos. Después, navegación fluida y modo sin conexión para sectores, zonas, vías y boulders. |
| **Para quién** | Primero los amigos de la marcha blanca. Después, escaladores en la roca, sin señal. |
| **Por qué ahora** | La v1 está por cerrarse, la base es chica (migrar es casi gratis) y la idea es probar con gente real pagando lo mínimo. |
| **Restricción** | Backend en Laravel. Postgres en lugar de MySQL. Sin Supabase. Sin plataformas que se duermen. DOM Cloud Lite (US$1,50/mes): sin procesos permanentes y sin cron (lo prohíbe bajo el plan Kit), así que nada puede depender de `queue:work` ni de tareas programadas (los correos van con `QUEUE_CONNECTION=sync`). |

## Orden

1. **Migrar a Postgres.**
2. **Hosting y marcha blanca.** DOM Cloud Lite, servidor SAO, con tests y deploy por webhook en cada push a `main` (`docs/DEPLOY-DOMCLOUD.md`). El VPS propio queda como alternativa (`docs/DEPLOY.md`).
3. **Navegación fluida.** Sin recargar la página completa (Turbo o View Transitions). El scroll se conserva, salvo al paginar.
4. **Modo sin conexión.** La persona guarda a mano cada sector ("Disponible sin conexión"). Sin señal puede ver, crear y editar sectores, zonas, vías y boulders, incluidos los topos y sus fotos. Al volver la conexión se sincroniza, con detección de conflictos (ver abajo).

## Cómo se mide el éxito

- **Marcha blanca:** un push actualiza el sitio solo. Unas 10 personas se registran, reciben el correo de verificación y usan el sitio sin caídas ni demoras, por US$1,50 al mes.
- **Sin conexión:** guardas un sector en casa y en la roca lo abres en modo avión. Corriges una vía y trazas un topo con una foto nueva. Al volver la señal se sube todo, sin pisar lo que editaron otros.

## Cómo sincroniza

Como en Curvia: la sincronización la hace el navegador, no el servidor.

- **Sin señal:** lo creado o editado, incluidas las fotos ya reducidas (~1 MB en WebP), queda en IndexedDB. El service worker guarda solo los archivos del sitio.
- **Al volver la red:** la app envía los cambios con las peticiones de siempre. El servidor los procesa en el momento, sin worker ni cola.
- **Sin duplicados:** cada creación lleva un identificador generado en el teléfono. Si un envío se corta y se reintenta, el servidor lo reconoce y no crea dos veces la misma zona o vía.
- **Conflictos:** si otra persona cambió lo mismo mientras tanto, gana el último en sincronizar, pero **se avisa**. Por ejemplo: "Mientras estabas sin conexión, @otro cambió el grado de *La Fisura* (6b → 6b+). Tu cambio quedó aplicado; lo anterior está en el historial". Lo pisado se puede revertir desde el historial.

## Guardar sectores depende de cada persona, y se dice

Los navegadores pueden borrar los datos guardados; Safari en iPhone lo hace a los 7 días sin uso, si la app no está instalada. Por eso la interfaz lo explica:

- **Cada sector muestra su estado:** "Guardado · actualizado hace 2 días · 18 MB".
- **Sin señal, un aviso:** dice qué sectores están disponibles.
- **Cambios pendientes:** un contador como "3 cambios sin subir". No se puede cerrar sesión ni borrar los datos sin una advertencia.
- **Al guardar el primer sector:** se pide almacenamiento persistente y se sugiere instalar la app.

## Fuera de alcance

- Sin conexión: el blog, los comentarios, los likes, la moderación, el panel admin y el login.
- Reescribir el frontend en React o Vue.
- Pings para mantener despierto el servicio.
- Pagar más que el plan Lite durante la marcha blanca (el plan Kit solo si hiciera falta un worker real).
- Elegir entre versiones al sincronizar: se avisa, no se pregunta.
- Sincronizar en segundo plano con la app cerrada (Background Sync solo existe en Chrome y Android).
- Descargar toda la base automáticamente.
