# Manual de Usuario - Summithorns

**Basado en:** ISO/IEC/IEEE 26514:2022  
**Versión:** 1.1.0  
**Fecha:** 16/11/2026  
**Audiencia:** Escaladores (visitantes y usuarios registrados), moderadores y administradores

---

## Tabla de Contenidos

1. [Introducción](#1-introducción)
2. [Primeros Pasos](#2-primeros-pasos)
3. [Funcionalidades Principales](#3-funcionalidades-principales)
4. [Casos de Uso](#4-casos-de-uso)
5. [Preguntas Frecuentes](#5-preguntas-frecuentes)
6. [Soporte](#6-soporte)

---

## 1. Introducción

### 1.1 ¿Qué es Summithorns?
Summithorns es una plataforma web para descubrir **sectores** de escalada. En cada sector puedes ver:
- cómo llegar;
- sus zonas;
- los boulders o vías deportivas de cada zona, con su número de línea y grado.

La información la mantiene la comunidad: cualquier usuario con el correo verificado puede sumar sectores, zonas y líneas, o corregirlos. Cada cambio queda en un historial público y el equipo de moderación puede revertirlo.

También tiene un blog sobre escalada. Si tienes cuenta, puedes guardar sectores en favoritos, comentar y reportar problemas.

### 1.2 ¿Para quién es este sistema?
- **Visitantes:** buscan dónde escalar y qué líneas hay en cada sector. No necesitan cuenta para consultar.
- **Usuarios registrados:** guardan favoritos, comentan y tienen un perfil público. Con el correo verificado, además, suman y editan sectores, zonas y líneas, y reportan problemas.
- **Autores del blog:** usuarios cuyo rol tiene permiso para escribir artículos.
- **Moderadores:** atienden los reportes, revierten cambios y restauran lo que se envió a la papelera.
- **Administradores:** gestionan usuarios, roles, catálogos (tipos de escalada y grados), etiquetas del blog y comentarios.

### 1.3 Requisitos del Sistema

**Navegadores compatibles:** versiones recientes de Google Chrome, Mozilla Firefox, Microsoft Edge o Safari, con JavaScript habilitado. El mapa, los favoritos y los filtros lo necesitan.

**Dispositivos:** el sitio está pensado para verse bien en celular, tablet y escritorio. Tiene tema claro y oscuro.

**Conexión a Internet:** necesaria. Los mapas y las imágenes se cargan desde servicios externos.

---

## 2. Primeros Pasos

### 2.1 Acceder al Sistema

1. Abre tu navegador.
2. Ve a: <!-- TODO: completar URL de producción -->
3. Llegarás a la página de inicio. No necesitas cuenta para explorar sectores ni leer el blog.

### 2.2 Crear una cuenta e iniciar sesión

**Registrarse**
1. En el menú, haz clic en **Regístrate**.
2. Completa:
   - **Nombre de usuario**: único y visible en tu perfil y comentarios.
   - **Correo electrónico**: también único.
   - **Contraseña** y su confirmación.
3. Envía el formulario. Quedarás con la sesión iniciada y verás la pantalla **Verifica tu correo**.
4. Abre el correo que te enviamos y haz clic en el enlace de verificación. Si no llega, usa el botón de la misma pantalla para reenviarlo.

> Sin verificar el correo puedes comentar y guardar favoritos, pero no sumar ni editar sectores ni reportar.

**Iniciar sesión**
1. En el menú, haz clic en **Inicia Sesión**. También puedes usar el ícono de usuario.
2. Ingresa tu **correo** y tu **contraseña**.
3. Haz clic en el botón para ingresar.

> Si llegaste al login desde un sector (por ejemplo, para comentar), después de iniciar sesión vuelves a ese sector.

### 2.3 Recuperar Contraseña

1. En la pantalla de inicio de sesión, haz clic en **¿Olvidaste tu contraseña?**
2. Ingresa tu correo electrónico.
3. Revisa tu correo (y la carpeta de spam) y sigue el enlace para definir una nueva contraseña.

> Por seguridad, la respuesta es la misma exista o no la cuenta, y solo se envía un correo por minuto para la misma cuenta.

### 2.4 Navegación Básica

**Menú Principal:**
- **Sectores**: listado con filtros de todos los sectores.
- **Blog**: artículos y noticias.
- **Nosotros**: información sobre el proyecto y formulario de **Contacto**.
- **Inicia Sesión / Regístrate**: aparecen cuando no has iniciado sesión.

**Menú de usuario** (ícono de usuario, con la sesión iniciada):
- **Mi perfil**.
- **Mis artículos**: solo si tu rol puede escribir en el blog.
- **Moderación**: solo para moderadores. Muestra cuántos reportes hay pendientes.
- **Administración**: solo si tu rol tiene algún permiso del panel.
- **Cerrar sesión**.

**Tema claro / oscuro:** el botón del encabezado cambia el tema. Por defecto se sigue el del sistema.

**Notificaciones:** las confirmaciones y los errores aparecen como avisos emergentes. Por ejemplo: "Tu comentario ha sido publicado."

---

## 3. Funcionalidades Principales

### 3.1 Explorar sectores en el mapa

#### ¿Qué puedes hacer?
En la página de inicio hay un mapa con todos los sectores. Los que están cerca se agrupan en un círculo con un número; al acercarte se separan. Cada marcador muestra el nombre del sector, el tipo de escalada (Boulder o Deportiva) y la cantidad de boulders o vías.

#### ¿Cómo hacerlo?
1. Entra a la página de inicio.
2. Acerca el mapa con la rueda del mouse o con los dedos, o haz clic en un grupo para ampliarlo.
3. Haz clic en un marcador y luego en el enlace para abrir el sector.

---

### 3.2 Buscar y filtrar sectores

1. Ve a **Sectores** en el menú. Aparecen en tarjetas, 6 por página, de los más recientes a los más antiguos.
2. Usa **Buscar sector** para filtrar por nombre.
3. Abre **Filtros** para elegir **Tipo de escalada**, **Acceso** (bus, auto, bicicleta) y **Región**. Los resultados se actualizan al instante.
4. **Limpiar filtros** vuelve al listado completo.

---

### 3.3 Ver el detalle de un sector

Cada sector muestra:
- imagen y descripción;
- **Cómo se llega**: accesos disponibles (bus, auto o bicicleta) y un botón que abre Google Maps con la ruta;
- total de vías o boulders;
- la lista de **zonas**;
- comentarios de otros usuarios;
- el enlace a su **historial** de cambios.

---

### 3.4 Ver boulders y vías de una zona

#### ¿Qué puedes hacer?
Consultar las líneas de una zona, ordenadas por dificultad:
- **Número de línea**: el orden en que aparece en la roca.
- **Nombre**.
- **Grado**. Una línea sin grado es un proyecto.
- **Abridor**: si no se conoce, aparece "Desconocido".

Si el sector es de tipo **Boulder** verás boulders; si es **Deportiva**, verás vías. Arriba de la lista hay un gráfico con cuántas líneas hay en cada rango de dificultad. Puedes filtrar la lista por grado.

**Grados en tu sistema preferido:** si en tu perfil eliges un sistema (por ejemplo, Francés para vías o Fontainebleau para boulder), los grados se muestran convertidos a ese sistema.

---

### 3.5 Sumar y editar sectores, zonas y líneas

#### ¿Quién puede?
Cualquier usuario con el **correo verificado**.

#### ¿Cómo hacerlo?
- **Sector nuevo:** en **Sectores**, usa **Agregar sector**. Completa:
  - nombre (único);
  - tipo de escalada;
  - foto (PNG, JPG o WebP, hasta 5 MB);
  - descripción (al menos 30 caracteres);
  - accesos;
  - ubicación en el mapa. La región se completa sola al elegir el punto.
- **Zona nueva:** desde la página del sector. Lleva nombre, foto y detalles opcionales.
- **Línea nueva:** desde la página de la zona. Lleva número de línea (opcional), nombre y grado (opcional).
- **Editar:** usa el botón **Editar** en el sector, la zona o la línea.

> Las fotos se recortan automáticamente a 800×600 px.

**Resultado esperado:** el cambio se publica al instante y queda registrado en el historial con tu nombre.

---

### 3.6 Historial de cambios

- Cada sector tiene su **Historial**: quién cambió qué y cuándo, incluidas sus zonas y líneas. En **Sectores → Actividad reciente** se ven los últimos cambios de todo el sitio.
- En tu perfil aparecen tus **Aportes**.
- Los moderadores pueden **revertir** un cambio desde el historial. La reversión también queda registrada.

---

### 3.7 Reportar un problema

Si ves información incorrecta, un duplicado o contenido inapropiado:
1. Usa el botón de reportar (ícono de bandera) en el sector, la zona, la línea, el comentario, el artículo o el cambio del historial.
2. Elige el motivo:
   - Información incorrecta.
   - Ubicación incorrecta.
   - Duplicado.
   - Ya no existe o está cerrado.
   - Vandalismo.
   - Contenido inapropiado.
   - Otro. En este caso, cuéntanos el problema en hasta 500 caracteres.
3. Envía. El equipo de moderación lo revisará.

> Necesitas el correo verificado para reportar.

---

### 3.8 Guardar sectores en favoritos

1. Inicia sesión.
2. Haz clic en el ícono de favorito del sector, en el listado o en su página.
3. Haz clic otra vez para quitarlo.

**Resultado esperado:** el ícono cambia al instante, sin recargar la página. Tus favoritos aparecen en tu perfil.

---

### 3.9 Comentar y responder

1. Inicia sesión. Si no lo has hecho, la sección de comentarios te invita a ingresar.
2. Al final de la página del sector, escribe tu comentario (**máximo 150 caracteres**) y envíalo.
3. Para responder, usa **Responder** bajo el comentario.
4. Para borrar un comentario tuyo, usa el botón de eliminar y confirma.

---

### 3.10 Tu perfil

Tu perfil es público y muestra tu información, tus sectores favoritos, tus aportes y tus artículos del blog.

1. Abre **Mi perfil** desde el menú de usuario.
2. Usa **Editar perfil**. La edición se abre en la misma página.
3. Completa:
   - **Nombre** (obligatorio) y **apellido**.
   - **Foto de perfil**: PNG o JPG de hasta 2 MB. Si no subes una, se usa una imagen por defecto.
   - **Ubicación** y **bio** (hasta 300 caracteres).
   - **Sitio web**, **Instagram** y **Facebook**.
   - **Sistema de grados preferido** para vías y para boulder.
4. Guarda.

> Solo tú puedes editar tu perfil.

---

### 3.11 Blog

**Leer**
1. Ve a **Blog** en el menú. Los artículos aparecen 6 por página, los más recientes primero.
2. Filtra por **etiqueta** para ver solo un tema.
3. Haz clic en un artículo para leerlo completo.

**Escribir** (solo si tu rol tiene permiso)
1. En el menú de usuario, abre **Mis artículos** y crea uno nuevo.
2. Completa:
   - título (hasta 150 caracteres);
   - al menos una etiqueta;
   - foto;
   - contenido con formato (al menos 50 caracteres).
3. Publica. Desde **Mis artículos** puedes editarlos o eliminarlos.

---

### 3.12 Contacto

1. Ve a **Nosotros** y baja hasta el formulario de contacto, o usa **Contacto** en el pie de página.
2. Completa **Nombre**, **Correo**, **Razón** (*Quiero colaborar*, *Consulta general* u *Otra*) y **Mensaje**.
3. Envía. Verás el aviso "¡Gracias por escribirnos! Te responderemos a la brevedad."

---

### 3.13 Moderación (solo moderadores)

Desde **Moderación** en el menú de usuario:
- **Reportes**: lista los reportes pendientes, resueltos y descartados. En cada uno puedes:
  - abrir o editar el contenido;
  - **Marcar como resuelto** o **Descartar**, con una nota opcional;
  - enviar el contenido a la papelera;
  - en un artículo del blog, **eliminarlo** (los artículos no tienen papelera: es definitivo y la confirmación lo advierte);
  - revertir el cambio reportado;
  - reabrir un reporte cerrado.
- **Papelera**: muestra lo que se envió a la papelera, separado por tipo (sectores, zonas, líneas, comentarios…). Desde aquí se puede **restaurar**.

> Nada se borra definitivamente desde la moderación: todo se puede restaurar.

---

### 3.14 Panel de administración

Desde **Administración** en el menú de usuario. Cada sección pide su propio permiso, así que no todos los administradores ven todas.

| Sección | Qué se gestiona |
|---------|-----------------|
| **Usuarios** | Ver usuarios y cambiarles el rol. |
| **Roles** | Crear, editar y eliminar roles y elegir sus permisos. |
| **Comentarios** | Revisar comentarios, enviarlos a la papelera y restaurarlos. |
| **Etiquetas del blog** | Renombrar, fusionar y eliminar etiquetas. |
| **Tipos de escalada** | Por ejemplo: Boulder, Deportiva. Se pueden retirar y restaurar. |
| **Grados y sistemas de graduación** | Los sistemas (V-scale, Fontainebleau, YDS, Francés…) y sus grados. Un grado retirado deja de ofrecerse, pero las líneas que ya lo tenían lo conservan. |
| **Actividad** | El registro de cambios de todo el sitio. |

> Los sectores, zonas y líneas no se gestionan desde aquí: los mantiene la comunidad (ver §3.5) y los modera el equipo de moderación (ver §3.13).

---

## 4. Casos de Uso

### 4.1 Caso de Uso: Planificar una salida a escalar

**Objetivo:** Encontrar un sector de boulder y saber cómo llegar.

**Pasos:**
1. En **Sectores**, filtra por tipo **Boulder** y por tu región.
2. Abre el sector y revisa los accesos (bus/auto/bici) y la descripción.
3. Revisa las zonas y la distribución de grados de sus boulders.
4. Abre la ruta en Google Maps desde **Cómo se llega**.

**Resultado:** sabes adónde ir, cómo llegar y qué líneas te esperan.

**Ejemplo práctico:**
> Quieres probar boulders de grado intermedio. En la zona filtras la lista por el rango de grado que buscas y anotas los números de línea para encontrarlos en la roca.

---

### 4.2 Caso de Uso: Sumar un sector que conoces

**Objetivo:** Que un sector que no está en Summithorns aparezca en el mapa.

**Pasos:**
1. Regístrate y verifica tu correo.
2. En **Sectores**, usa **Agregar sector** y completa el formulario, eligiendo el punto en el mapa.
3. Desde la página del sector, agrega sus zonas y, dentro de cada zona, sus líneas.

**Resultado:** el sector queda publicado y tus aportes aparecen en tu perfil.

---

### 4.3 Caso de Uso: Avisar a la comunidad

**Objetivo:** Avisar sobre el estado de un sector o corregir un error.

**Pasos:**
1. Para una novedad (por ejemplo: "Camino de acceso cortado por lluvia"), deja un comentario en el sector.
2. Para un dato equivocado, edítalo tú mismo o usa **Reportar** si no estás seguro.

**Resultado:** el resto de los escaladores ve el aviso, y el equipo de moderación revisa el reporte.

---

## 5. Preguntas Frecuentes

### 5.1 Acceso y Seguridad

**P: ¿Necesito cuenta para ver los sectores?**  
R: No. Solo la necesitas para guardar favoritos, comentar, aportar y tener perfil.

**P: No me llegó el correo de verificación o de recuperación.**  
R: Revisa spam y espera unos minutos, porque los correos se envían en segundo plano. En la pantalla de verificación puedes pedir que se reenvíe.

**P: ¿Cómo cambio mi contraseña?**  
R: Usa **¿Olvidaste tu contraseña?** en el inicio de sesión. Te llegará un enlace para definir una nueva.

**P: ¿Puedo usar Summithorns en el celular?**  
R: Sí, el sitio es responsive.

### 5.2 Funcionalidades

**P: ¿Por qué no puedo editar un sector?**  
R: Necesitas verificar tu correo. Revisa tu bandeja o pide que se reenvíe el enlace desde la pantalla de verificación.

**P: Alguien cambió mal un dato, ¿se puede deshacer?**  
R: Sí. Repórtalo y un moderador puede revertir el cambio desde el historial.

**P: ¿Puedo editar un comentario?**  
R: Por ahora no. Puedes borrarlo y escribirlo de nuevo.

**P: ¿Por qué una línea dice "Desconocido" en Abridor?**  
R: Porque todavía no se ha registrado quién abrió esa línea.

**P: ¿Por qué una línea no tiene grado?**  
R: Es un proyecto: todavía no tiene grado propuesto.

**P: ¿Puedo seguir a otros escaladores?**  
R: Todavía no. Es una función planificada.

### 5.3 Problemas Técnicos

**P: El mapa o los filtros no cargan, ¿qué hago?**  
R:
1. Verifica tu conexión. El mapa usa servicios externos.
2. Desactiva bloqueadores que puedan impedir cargar scripts externos.
3. Recarga la página (F5). Si el problema sigue, avísanos por **Contacto**.

**P: ¿Por qué no veo Moderación o Administración en el menú?**  
R: Solo aparecen si tu rol tiene esos permisos.

---

## 6. Soporte

### 6.1 Contacto

Usa el formulario de contacto de **Nosotros** con la razón *Consulta general* u *Otra*.  
<!-- TODO: completar correo de soporte / redes sociales si se quieren publicar -->

### 6.2 Reportar un Problema

Si el problema es con un contenido (un dato equivocado, un duplicado), usa el botón de **reportar** de ese contenido (ver §3.7).

Si es un problema del sitio, escríbenos por **Contacto** e incluye:
1. Descripción del problema.
2. Página donde ocurrió (URL).
3. Pasos para reproducirlo.
4. Capturas de pantalla (si aplica).
5. Navegador y dispositivo que usas.

### 6.3 Recursos Adicionales

- Sección **Nosotros** del sitio.
- **Blog** de Summithorns.

---

## Glosario

| Término | Definición |
|---------|------------|
| **Sector** | Lugar de escalada (cerro, quebrada, zona rocosa). |
| **Zona** | Parte de un sector que agrupa líneas. |
| **Boulder** | Escalada en bloques de poca altura, sin cuerda, sobre colchonetas (crash pads). |
| **Vía deportiva** | Escalada con cuerda y protecciones fijas en la roca. |
| **Línea** | Un boulder o una vía; su número indica el orden dentro de la zona. |
| **Grado** | Dificultad de una línea, en un sistema de graduación (V-scale, Fontainebleau, YDS, Francés…). |
| **Proyecto** | Línea que todavía no tiene grado. |
| **Abridor** | Persona que escaló y documentó una línea por primera vez. |
| **Favorito** | Marca personal sobre un sector que se guarda en tu perfil. |
| **Historial** | Registro público de los cambios hechos a un sector, sus zonas y sus líneas. |
| **Papelera** | Donde queda lo eliminado; un moderador puede restaurarlo. |

---

## Control de Versiones

| Versión | Fecha | Cambios |
|---------|-------|---------|
| 1.0.0 | 05/10/2026 | Versión inicial |
| 1.1.0 | 16/11/2026 | Edición comunitaria, historial, reportes, moderación, blog con autores y etiquetas, grados unificados y sistema preferido, panel por permisos; "spots" pasa a "sectores" |

---

## Notas

**Sugerencia:** antes de ir a un sector, revisa sus comentarios recientes. Otros escaladores suelen avisar sobre accesos o condiciones.

**Advertencia:** la escalada es una actividad de riesgo. La información de Summithorns la aporta la comunidad y es referencial; evalúa siempre las condiciones del lugar y usa el equipo adecuado.

**Mejores Prácticas:** respeta los accesos, no dejes basura y cuida la roca. Así los sectores siguen abiertos para todos.
