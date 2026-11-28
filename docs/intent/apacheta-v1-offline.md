# Intención: de la v1 a la marcha blanca y al modo sin conexión

Acordada el 2026-11-28.

| | |
|---|---|
| **Resultado** | Apacheta en Postgres, publicada en un servidor gratis propio con deploy automático en cada push, para una marcha blanca de unos 10 amigos. Después, navegación fluida y modo sin conexión para sectores, zonas, vías y boulders. |
| **Para quién** | Primero los amigos de la marcha blanca. Después, escaladores en la roca, sin señal. |
| **Por qué ahora** | La v1 está por cerrarse, la base es chica (migrar es casi gratis) y la idea es probar con gente real sin pagar. |
| **Restricción** | Backend en Laravel. Postgres en lugar de MySQL. Sin Supabase. Sin plataformas que se duermen. Se reusan `deploy/server-setup.sh` y el workflow de deploy. |

## Orden

1. **Migrar a Postgres.**
2. **Servidor gratis y marcha blanca.** Un servidor Ubuntu propio que no se duerma, con deploy en cada push a `main`.
3. **Navegación fluida.** Sin recargar la página completa (Turbo o View Transitions). El scroll se conserva, salvo al paginar.
4. **Modo sin conexión.** La persona guarda a mano cada sector ("Disponible sin conexión"). Sin señal puede ver, crear y editar sectores, zonas, vías y boulders, incluidos los topos y sus fotos. Al volver la conexión se sincroniza, con detección de conflictos.

## Cómo se mide el éxito

- **Marcha blanca:** un push actualiza el sitio solo. Unas 10 personas se registran, reciben el correo de verificación y usan el sitio sin caídas ni demoras, por $0.
- **Sin conexión:** guardas un sector en casa y en la roca lo abres en modo avión. Corriges una vía y trazas un topo con una foto nueva. Al volver la señal se sube todo, sin pisar lo que editaron otros.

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
- Pagar hosting antes de la marcha blanca.
- Descargar toda la base automáticamente.
