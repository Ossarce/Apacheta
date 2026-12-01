import { cropAvatar } from './profile/avatar-cropper.js';
import { downscaleImage } from './images/downscale.js';
import { onPage, listen, pageSignal } from './lifecycle.js';
import { loadLeaflet, loadQuill } from './vendor/loaders.js';
import * as Turbo from '@hotwired/turbo';
import { standalone, canInstall, promptInstall, installSteps, onInstallChange } from './pwa.js';

onPage(function(signal) {
    eventListeners();
    toggleStickyHeader();
    initThemeToggle();
    initToasts();
    initProfileEditor();
    initSpotsFilters();
    initBlogTags();
    initClimbList();
    initCommentDelete();
    initConfirmForms();
    initReportDialog();
    initRoleDialog();
    initCatalogDialog();
    initTagMergeDialog();
    initTagInput();
    initRevertDialog();
    initPanelNav();
    initUserMenu();
    initRichText();
    initImagePreview();
    initLocationPicker(signal);
    initHomeMap(signal);
    initTopoEditorPage();
    initPasswordToggles();
    initSubmitOnce();
    initForgotPasswordEmail();
    initInstallApp();
});

// Login: "¿Olvidaste tu contraseña?" lleva el correo al formulario de restablecimiento si ya es válido
function initForgotPasswordEmail() {
    const link = document.getElementById('forgot-password-link');
    const email = document.getElementById('email');
    if (!link || !email) return;
    link.addEventListener('click', function () {
        if (email.value && email.checkValidity()) {
            this.href = this.href.split('?')[0] + '?email=' + encodeURIComponent(email.value);
        }
    });
}

// Mapa de sectores de la portada: el módulo (y Leaflet) solo se descargan si la página lo tiene
function initHomeMap(signal) {
    if (!document.getElementById('home-map-data')) return;
    import('./map/home-map.js').then(({ initHomeMap }) => initHomeMap(signal));
}

// Editor de topos: se descarga solo en su página
function initTopoEditorPage() {
    if (!document.getElementById('topo-editor-data')) return;
    import('./topo/editor.js').then(({ initTopoEditor }) => initTopoEditor());
}

// "Instalar la app" (footer): con aviso del navegador (Android, Chrome/Edge) lo abre; si no (iPhone/iPad, Firefox,
// Safari en Mac) muestra los pasos para ese equipo. Oculto si ya se usa como app instalada.
function initInstallApp() {
    const button = document.querySelector('[data-install-app]');
    const dialog = document.querySelector('[data-install-dialog]');
    if (!button || !dialog || standalone()) return;

    button.hidden = false;
    button.addEventListener('click', async () => {
        if (canInstall()) {
            await promptInstall();
            return;
        }
        const steps = dialog.querySelector('[data-install-steps]');
        steps.replaceChildren(...installSteps().map((part) => {
            if (!Array.isArray(part)) return document.createTextNode(part);
            const strong = document.createElement('strong');
            strong.textContent = part[0];
            return strong;
        }));
        dialog.showModal();
    });
    // Clic fuera de la caja = cerrar
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    // Instalada desde el menú del navegador mientras la página estaba abierta: ya no hace falta el botón
    const stop = onInstallChange(() => { if (standalone()) button.hidden = true; });
    pageSignal()?.addEventListener('abort', stop, { once: true });
}

// URL nueva sin recargar (filtros por fetch). Con Turbo y no con history.pushState: así la entrada es de Turbo y al
// volver atrás o adelante Turbo restaura la página que corresponde (con pushState directo cambiaba solo la URL)
function pushHistory(url) {
    Turbo.navigator.history.push(new URL(url, window.location.href));
}

// Antes de que Turbo guarde la página en su caché (para mostrarla al volver atrás): sin menús ni diálogos abiertos,
// sin avisos ya vistos y con los formularios de envío único listos para volver a usarse
document.addEventListener('turbo:before-cache', () => {
    const nav = document.querySelector('.nav-bar.show');
    if (nav) responsiveNav();
    document.querySelectorAll('[data-user-menu].is-open').forEach(menu => menu.classList.remove('is-open'));
    document.querySelectorAll('dialog[open]').forEach(dialog => dialog.close());
    document.querySelectorAll('.toast-region > *').forEach(toast => toast.remove());
    document.querySelectorAll('form[data-submit-once][data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        const button = form.querySelector('[type="submit"]');
        if (button) {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    });
});

// Una sola vez por carga del documento (no por página): espera el evento load
initIconFallback();

// Formularios lentos (subida de fotos): form[data-submit-once] desactiva su botón al enviar para que un doble clic
// no lo mande dos veces. data-busy-text en el botón = texto mientras se envía.
function initSubmitOnce() {
    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const button = form.querySelector('[type="submit"]');
            if (form.dataset.submitting) {
                event.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';
            if (!button) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            if (button.dataset.busyText) button.textContent = button.dataset.busyText;
        });
    });

    // Volver con el botón "atrás" (bfcache) no debe dejar el formulario bloqueado
    listen(window, 'pageshow', (event) => {
        if (!event.persisted) return;
        document.querySelectorAll('form[data-submit-once][data-submitting]').forEach((form) => {
            delete form.dataset.submitting;
            const button = form.querySelector('[type="submit"]');
            if (button) {
                button.disabled = false;
                button.removeAttribute('aria-busy');
            }
        });
    });
}

// Mostrar/ocultar contraseña (<x-field type="password">): el botón viene oculto y solo se muestra con JS.
// aria-pressed y la etiqueta dicen el estado; el foco queda en el botón para seguir alternando.
function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach(button => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) return;
        button.hidden = false;
        button.addEventListener('click', function() {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            button.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
            button.querySelector('.material-symbols-rounded').textContent = show ? 'visibility_off' : 'visibility';
        });
        // Al enviar vuelve a ser password: el navegador no la guarda como texto en el autocompletado de formularios
        input.form?.addEventListener('submit', () => { input.type = 'password'; });
    });
}

// Señal débil en la roca: si la fuente de íconos no llegó, se ocultan (las etiquetas de texto y los
// aria-label siguen). Tras load, cuando la hoja de Google Fonts ya tuvo su oportunidad.
function initIconFallback() {
    if (!document.fonts?.load) return;
    window.addEventListener('load', () => {
        document.fonts.load('24px "Material Symbols Rounded"')
            .then(faces => { if (!faces.length) document.documentElement.classList.add('icons-off'); })
            .catch(() => document.documentElement.classList.add('icons-off'));
    });
}

function eventListeners() {
    const mobileMenu = document.querySelector('.hamburguer-menu');

    if(mobileMenu) {
        mobileMenu.addEventListener('click', responsiveNav);

        // Menú móvil abierto: Escape lo cierra (y el foco vuelve a la hamburguesa); tocar fuera del header también
        const isNavOpen = () => document.querySelector('.nav-bar')?.classList.contains('show');
        listen(document, 'keydown', function(e) {
            if (e.key === 'Escape' && isNavOpen()) {
                responsiveNav();
                mobileMenu.focus();
            }
        });
        listen(document, 'click', function(e) {
            if (isNavOpen() && !e.target.closest('.header')) responsiveNav();
        });
    }

    // Delegación: las cards de /spots se re-renderizan por fetch al filtrar
    listen(document, 'click', function(e) {
        const likeButton = e.target.closest('.like-icon');
        if (likeButton) {
            toggleSpotLikeButton(likeButton);
        }
    });

    const replyButtons = document.querySelectorAll('.reply-btn');
    replyButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const commentId = button.getAttribute('data-comment-id');
            const replyForm = document.querySelector(`.reply-form[data-reply-form-id="${commentId}"]`);
            const open = replyForm.classList.toggle('show');
            button.setAttribute('aria-expanded', open);
            if (open) replyForm.querySelector('textarea, a')?.focus();
        });
    })

    // Contador de caracteres de los comentarios (data-char-limit en el textarea)
    document.querySelectorAll('[data-comment-input]').forEach(textarea => {
        const counter = document.getElementById(textarea.dataset.counter);
        textarea.addEventListener('input', () => {
            counter.textContent = `${textarea.value.length}/${textarea.maxLength}`;
        });
    });

    const showRepliesButtons = document.querySelectorAll('.show-replies');
    showRepliesButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const commentId = button.getAttribute('data-comment-id');
            const repliesContainer = document.querySelector(`.reply-container[data-replies-container-id="${commentId}"]`);
            button.setAttribute('aria-expanded', repliesContainer.classList.toggle('show'));
        });
    })

    // Enlace directo a una respuesta (#comment-{id}, p. ej. desde la bandeja de moderación):
    // las respuestas parten plegadas, así que se despliegan antes de llevar la vista hasta ella
    const linked = location.hash.startsWith('#comment-') ? document.getElementById(location.hash.slice(1)) : null;
    const container = linked?.closest('.reply-container');
    if (container && !container.classList.contains('show')) {
        document.querySelector(`.show-replies[data-comment-id="${container.dataset.repliesContainerId}"]`)?.click();
        linked.scrollIntoView();
    }
}

function responsiveNav() {
    const hamburguer = document.querySelector('.hamburger');
    const navBar = document.querySelector('.nav-bar');

    navBar.classList.toggle('show');

    const toggleBtn = document.querySelector('.hamburguer-menu');
    const isOpen = navBar.classList.contains('show');
    hamburguer.textContent = isOpen ? 'close' : 'menu'; // Material Symbols usa ligaduras
    toggleBtn.setAttribute('aria-expanded', isOpen);
    toggleBtn.setAttribute('aria-label', isOpen ? 'Cerrar menú' : 'Abrir menú');
}

// Tema: Automático (sigue al sistema) → Claro → Oscuro. La elección se recuerda en el equipo
// (localStorage "theme"; sin valor = automático). El <head> la aplica antes de pintar para que no parpadee.
// El ícono muestra el modo activo; la etiqueta dice también a cuál se cambia.
const THEME_ORDER = ['auto', 'light', 'dark'];
const THEME_INFO = {
    auto: { icon: 'contrast', label: 'Automático' },
    light: { icon: 'light_mode', label: 'Claro' },
    dark: { icon: 'dark_mode', label: 'Oscuro' },
};
// Color de la barra del sistema (Android, app instalada) = color del header en cada tema
const THEME_COLORS = { light: '#faf8f3', dark: '#24271f' };
const systemDark = window.matchMedia('(prefers-color-scheme: dark)');

function storedTheme() {
    try {
        const theme = localStorage.getItem('theme');
        return theme === 'light' || theme === 'dark' ? theme : 'auto';
    } catch (e) {
        return 'auto';
    }
}

function effectiveTheme(mode = storedTheme()) {
    return mode === 'auto' ? (systemDark.matches ? 'dark' : 'light') : mode;
}

function applyTheme(mode) {
    if (mode === 'auto') delete document.documentElement.dataset.theme;
    else document.documentElement.dataset.theme = mode;
    // Sin elección, cada meta vale para su modo del sistema (media en el layout); con elección, ambos la siguen
    document.querySelectorAll('meta[name="theme-color"]').forEach(meta => {
        const own = meta.media.includes('dark') ? 'dark' : 'light';
        meta.content = THEME_COLORS[mode === 'auto' ? own : mode];
    });
    updateThemeButtons(mode);
}

function updateThemeButtons(mode = storedTheme()) {
    const next = THEME_ORDER[(THEME_ORDER.indexOf(mode) + 1) % THEME_ORDER.length];
    const now = mode === 'auto'
        ? `Automático (ahora ${effectiveTheme(mode) === 'dark' ? 'oscuro' : 'claro'})`
        : THEME_INFO[mode].label;
    const label = `Tema: ${now}. Cambiar a ${THEME_INFO[next].label.toLowerCase()}`;
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
        button.querySelector('.material-symbols-rounded').textContent = THEME_INFO[mode].icon;
        button.setAttribute('aria-label', label);
        button.title = `Tema: ${now}`;
    });
}

function initThemeToggle() {
    const buttons = document.querySelectorAll('[data-theme-toggle]');
    if (!buttons.length) return;

    applyTheme(storedTheme());

    // En automático, el sistema cambió de modo: solo cambia la etiqueta ("ahora oscuro"); el CSS ya lo sigue solo
    listen(systemDark, 'change', () => updateThemeButtons());

    buttons.forEach(button => {
        button.addEventListener('click', function() {
            const mode = storedTheme();
            const next = THEME_ORDER[(THEME_ORDER.indexOf(mode) + 1) % THEME_ORDER.length];
            try {
                if (next === 'auto') localStorage.removeItem('theme');
                else localStorage.setItem('theme', next);
            } catch (e) {} // modo privado: cambia igual, sin recordarse
            applyTheme(next);
        });
    });
}

function toggleStickyHeader() {
    const header = document.querySelector('.header');
    if (!header) return; // el admin no tiene header
    const contenidoHeader = document.querySelector('.contenido-header');
    const body = document.querySelector('body');
    let navTop = header.offsetTop;


    // padding-top del body = altura real de la barra fija; no medir con el menú móvil abierto
    function syncStickyOffset() {
        // Alto de la barra para ubicar los toasts justo debajo
        document.documentElement.style.setProperty('--header-offset', `${header.offsetHeight}px`);
        // En la portada la barra ya flota sobre el hero (fuera del flujo): fija o no, no hay hueco que compensar
        if (!header.classList.contains('sticky') || header.classList.contains('inicio')) {
            body.style.paddingTop = '';
            return;
        }
        if (header.querySelector('.nav-bar.show')) return;
        body.style.paddingTop = `${header.offsetHeight}px`;
    }

    function updateStickyHeader() {
        navTop = header.offsetTop;  // Update the navTop value
        const wasSticky = header.classList.contains('sticky');

        if (window.scrollY > navTop) {
            header.classList.add('sticky');
            // .sticky-body reserva el alto de la barra fija; en la portada la barra ya flota sobre el hero
            body.classList.toggle('sticky-body', !header.classList.contains('inicio'));
            if (contenidoHeader) {
                contenidoHeader.classList.add('sticky-header');
            }
        } else {
            header.classList.remove('sticky');
            body.classList.remove('sticky-body');
            if (contenidoHeader) {
                contenidoHeader.classList.remove('sticky-header');
            }
        }

        if (wasSticky !== header.classList.contains('sticky')) syncStickyOffset();
    }

    // Call the function initially and add a scroll event listener
    if(header) {
        updateStickyHeader();
        syncStickyOffset();
        listen(window, 'scroll', updateStickyHeader);
        listen(window, 'resize', syncStickyOffset);
        // El padding del header se anima al fijarse: re-medir al terminar
        header.addEventListener('transitionend', function(e) {
            if (e.target === header && e.propertyName.startsWith('padding')) syncStickyOffset();
        });
    }
}

// Notificaciones (markup en resources/views/partials/toasts.blade.php)
const TOAST_ICONS = { success: 'check_circle', error: 'error', warning: 'warning', info: 'info' };

function initToasts() {
    document.querySelectorAll('.toast-region .toast').forEach(initToast);
}

function initToast(toast) {
    const duration = toast.classList.contains('toast--error') ? 8000 : 5000;
    let remaining = duration;
    let startedAt;
    let timer;
    let hovered = false;
    let focused = false;

    const start = () => {
        clearTimeout(timer);
        startedAt = Date.now();
        timer = setTimeout(() => dismissToast(toast), remaining);
    };
    const pause = () => {
        clearTimeout(timer);
        remaining = Math.max(remaining - (Date.now() - startedAt), 1500);
    };
    const update = (wasPaused) => {
        const paused = hovered || focused;
        if (paused && !wasPaused) pause();
        if (!paused && wasPaused) start();
    };

    // Se pausa mientras el mouse o el foco están encima, para poder leerlo
    toast.addEventListener('mouseenter', () => { const was = hovered || focused; hovered = true; update(was); });
    toast.addEventListener('mouseleave', () => { const was = hovered || focused; hovered = false; update(was); });
    toast.addEventListener('focusin', () => { const was = hovered || focused; focused = true; update(was); });
    toast.addEventListener('focusout', (e) => {
        if (toast.contains(e.relatedTarget)) return;
        const was = hovered || focused;
        focused = false;
        update(was);
    });
    toast.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') dismissToast(toast);
    });
    toast.querySelector('.toast-close').addEventListener('click', () => dismissToast(toast));

    start();
}

function dismissToast(toast) {
    if (toast.classList.contains('is-leaving')) return;
    toast.classList.add('is-leaving');
    const remove = () => toast.remove();
    toast.addEventListener('transitionend', remove, { once: true });
    // Sin transición (reduced motion) no hay transitionend
    setTimeout(remove, 300);
}

function showToast(message, type = 'success') {
    if (!TOAST_ICONS[type]) type = 'info';

    let region = document.querySelector('.toast-region');
    if (!region) {
        region = document.createElement('div');
        region.className = 'toast-region';
        region.setAttribute('aria-live', 'polite');
        document.body.appendChild(region);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast--${type}`;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    toast.innerHTML = `
        <span class="material-symbols-rounded toast-icon" aria-hidden="true">${TOAST_ICONS[type]}</span>
        <p class="toast-message"></p>
        <button type="button" class="toast-close" aria-label="Cerrar notificación">
            <span class="material-symbols-rounded" aria-hidden="true">close</span>
        </button>`;
    toast.querySelector('.toast-message').textContent = message;

    region.appendChild(toast);
    initToast(toast);
}

window.showToast = showToast;

// Edición del perfil en la misma tarjeta (profile/index + partials/card-view y edit-form).
// Guarda por fetch: 422 → errores bajo cada campo; 200 → reemplaza el modo vista con el HTML nuevo.
function initProfileEditor() {
    const card = document.querySelector('[data-profile-editor]');
    const form = card?.querySelector('[data-profile-form]');
    if (!form) return;

    const view = card.querySelector('[data-profile-view]');
    const submit = form.querySelector('[data-profile-submit]');
    const generalError = form.querySelector('[data-profile-form-error]');
    const avatarInput = form.querySelector('[data-avatar-input]');
    const avatarPreview = form.querySelector('[data-avatar-preview]');
    const bio = form.querySelector('[data-char-source]');
    const bioCount = form.querySelector('[data-char-count]');
    const MAX_AVATAR = 2 * 1024 * 1024;
    let previewUrl = null;

    const editButton = () => view.querySelector('[data-profile-edit]');

    function open() {
        view.hidden = true;
        form.hidden = false;
        editButton()?.setAttribute('aria-expanded', 'true');
        form.querySelector('input:not([type="hidden"]):not([type="file"]), textarea')?.focus();
    }

    function close() {
        form.hidden = true;
        view.hidden = false;
        editButton()?.setAttribute('aria-expanded', 'false');
        editButton()?.focus();
    }

    function resetForm() {
        form.reset();
        clearErrors();
        resetAvatarPreview();
        updateBioCount();
    }

    // --- Errores (mismo markup que components/field.blade.php) ---
    function fieldId(key) {
        return key.replace(/\./g, '-');
    }

    function clearErrors() {
        generalError.hidden = true;
        form.querySelectorAll('.field-error').forEach(el => el.remove());
        form.querySelectorAll('[aria-invalid="true"]').forEach(control => {
            control.removeAttribute('aria-invalid');
            const ids = (control.getAttribute('aria-describedby') || '').split(' ')
                .filter(id => id && !id.endsWith('-error'));
            ids.length ? control.setAttribute('aria-describedby', ids.join(' ')) : control.removeAttribute('aria-describedby');
        });
    }

    function setFieldError(key, message) {
        const id = fieldId(key);
        const control = document.getElementById(id);
        if (!control) return null;
        const field = control.closest('.field');
        const error = document.createElement('p');
        error.className = 'field-error';
        error.id = `${id}-error`;
        error.innerHTML = '<span class="material-symbols-rounded" aria-hidden="true">error</span>';
        error.append(document.createTextNode(message));
        field.appendChild(error);
        control.setAttribute('aria-invalid', 'true');
        const ids = (control.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
        control.setAttribute('aria-describedby', [...ids, error.id].join(' '));
        return control;
    }

    // --- Avatar: la persona elige el encuadre (profile/avatar-cropper) y se sube solo ese cuadrado ---
    const cropDialog = document.querySelector('[data-crop-dialog]');
    const MAX_SOURCE = 25 * 1024 * 1024; // la foto original: se recorta aquí, lo que sube pesa ~100 KB
    let croppedFile = null;

    function resetAvatarPreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        croppedFile = null;
        avatarPreview.src = avatarPreview.dataset.originalSrc;
    }

    avatarInput.addEventListener('change', async function() {
        form.querySelector('#profile-avatar-error')?.remove();
        const file = avatarInput.files[0];
        if (!file) return; // cerró el selector sin elegir: se mantiene lo que había
        if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
            avatarInput.value = '';
            resetAvatarPreview();
            setFieldError('profile.avatar', 'La foto debe ser PNG, JPG o WEBP.');
            return;
        }

        // Sin el diálogo (o sin canvas): se sube la foto tal cual y el servidor la recorta al centro
        if (!cropDialog || typeof cropDialog.showModal !== 'function') {
            if (file.size > MAX_AVATAR) {
                avatarInput.value = '';
                setFieldError('profile.avatar', 'La foto debe pesar como máximo 2 MB.');
                return;
            }
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            avatarPreview.src = previewUrl;
            return;
        }

        if (file.size > MAX_SOURCE) {
            avatarInput.value = '';
            setFieldError('profile.avatar', 'La foto es demasiado pesada (máximo 25 MB).');
            return;
        }

        const result = await cropAvatar(cropDialog, file);
        // Se vuelve a poder elegir la misma foto (sin esto, el "change" no se dispara de nuevo)
        avatarInput.value = '';
        if (!result) {
            avatarInput.focus();
            return; // cancelado: queda la foto que había
        }

        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = result.url;
        avatarPreview.src = previewUrl;
        const extension = result.blob.type === 'image/webp' ? 'webp' : 'jpg';
        croppedFile = new File([result.blob], `avatar.${extension}`, { type: result.blob.type });
        avatarInput.focus();
    });

    // El cuadrado recortado reemplaza a la foto original en el envío
    function avatarFormData() {
        const data = new FormData(form);
        if (croppedFile) data.set('profile[avatar]', croppedFile, croppedFile.name);
        return data;
    }

    // --- Contador de la bio ---
    function updateBioCount() {
        if (bio && bioCount) bioCount.textContent = `${bio.value.length}/300`;
    }
    bio?.addEventListener('input', updateBioCount);

    // --- Abrir / cerrar ---
    card.addEventListener('click', function(e) {
        if (e.target.closest('[data-profile-edit]')) {
            e.preventDefault();
            open();
        } else if (e.target.closest('[data-profile-cancel]')) {
            e.preventDefault();
            resetForm();
            close();
        }
    });

    form.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            resetForm();
            close();
        }
    });

    // --- Guardar sin recargar ---
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        clearErrors();
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        const label = submit.textContent;
        submit.textContent = 'Guardando…';

        try {
            const response = await fetch(form.action, {
                method: 'POST', // _method=PUT va en el FormData
                body: avatarFormData(),
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json().catch(() => ({}));

            if (response.status === 422 && data.errors) {
                let first = null;
                Object.entries(data.errors).forEach(([key, messages]) => {
                    const control = setFieldError(key, messages[0]);
                    first = first || control;
                });
                first?.focus();
                return;
            }
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            view.innerHTML = data.html;
            // Los valores guardados pasan a ser los "originales" para el próximo Cancelar
            form.querySelectorAll('input:not([type="hidden"]):not([type="file"]), textarea').forEach(control => {
                control.defaultValue = control.value;
            });
            const newAvatar = view.querySelector('.profile-avatar')?.src;
            if (newAvatar) avatarPreview.dataset.originalSrc = newAvatar;
            avatarInput.value = '';
            resetAvatarPreview();
            close();
            showToast(data.message || 'Perfil actualizado.');
        } catch (error) {
            generalError.hidden = false;
        } finally {
            submit.disabled = false;
            submit.removeAttribute('aria-busy');
            submit.textContent = label;
        }
    });
}

// El botón de favorito del detalle del sector es un toggle (aria-pressed)
function syncLikePressed(button) {
    if (button.hasAttribute('aria-pressed')) {
        button.setAttribute('aria-pressed', button.classList.contains('liked'));
    }
}

function isLoggedIn() {
    return document.querySelector('meta[name="logged-in"]')?.content === 'true';
}

function toggleSpotLikeButton(Button) {
    if (!isLoggedIn()) {
        console.log('User not logged in!');
        showToast('Inicia sesión para guardar tus sectores favoritos.', 'warning');

        return;
    }

    const spotId = Button.dataset.spotId;
    const action = Button.classList.contains('liked') ? 'unlike' : 'like';
    Button.classList.toggle('liked');
    syncLikePressed(Button);

    // AJAX request
    fetch(`/spots/${spotId}/like`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({ action: action })
    })
    .then(response => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
    })
    .then(data => {
        if(data.status === 'liked') {
            Button.classList.add('liked');
        } else {
            Button.classList.remove('liked');
        }
        syncLikePressed(Button);
    })
    // El corazón cambió antes de la respuesta: si falla, se devuelve a como estaba
    .catch(error => {
        console.error('Error:', error);
        Button.classList.toggle('liked', action === 'unlike');
        syncLikePressed(Button);
        showToast('No pudimos guardar el favorito. Inténtalo de nuevo.', 'error');
    });

}

// Filtros de /spots: búsqueda en tiempo real + checkboxes, filtrando en el servidor
// por fetch. Sin JS el formulario funciona con un GET normal (botón "Aplicar filtros").
function initSpotsFilters() {
    const form = document.querySelector('[data-spots-filters]');
    if (!form) return;

    const resultsContainer = document.querySelector('[data-spots-results-container]');
    const results = resultsContainer.querySelector('[data-spots-results]');
    const resultsCount = resultsContainer.querySelector('[data-spots-count]');
    const countBadge = form.querySelector('[data-spots-count-badge]');
    const searchInput = form.querySelector('input[name="q"]');
    const toggle = form.querySelector('[data-spots-toggle]');
    const panel = form.querySelector('[data-spots-panel]');
    const applyButton = form.querySelector('[data-spots-apply]');
    const clearLink = form.querySelector('[data-spots-clear]');
    const backdrop = document.querySelector('[data-spots-backdrop]');
    const closeButton = form.querySelector('[data-spots-close]');

    const desktopQuery = window.matchMedia('(min-width: 768px)');

    // Con JS activo el submit manual solo se usa en móvil: en escritorio los
    // filtros se aplican solos al marcar los checkboxes
    function syncApplyButton() {
        applyButton.hidden = desktopQuery.matches;
    }
    syncApplyButton();
    listen(desktopQuery, 'change', syncApplyButton);

    // Panel: en escritorio va fijo a la izquierda (sticky); en móvil es un
    // sidebar que entra desde la izquierda con fondo oscuro
    // En móvil el sidebar abierto es un diálogo modal: el foco no sale de él
    function openPanel() {
        panel.classList.add('is-open');
        backdrop.classList.add('is-open');
        document.body.classList.add('spots-drawer-open');
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-modal', 'true');
        toggle.setAttribute('aria-expanded', 'true');
        closeButton.focus();
    }

    function closePanel(returnFocus = true) {
        panel.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        document.body.classList.remove('spots-drawer-open');
        panel.removeAttribute('role');
        panel.removeAttribute('aria-modal');
        toggle.setAttribute('aria-expanded', 'false');
        if (returnFocus) toggle.focus();
    }

    // Trampa de foco: Tab / Shift+Tab ciclan dentro del sidebar abierto
    panel.addEventListener('keydown', function(e) {
        if (e.key !== 'Tab' || !panel.classList.contains('is-open')) return;
        const focusables = [...panel.querySelectorAll('a[href], button, input, select, textarea')]
            .filter(el => !el.disabled && !el.hidden && el.offsetParent !== null);
        if (!focusables.length) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    });

    toggle.addEventListener('click', openPanel);
    closeButton.addEventListener('click', function() {
        closePanel();
    });
    backdrop.addEventListener('click', function() {
        closePanel();
    });
    listen(document, 'keydown', function(e) {
        if (e.key === 'Escape' && panel.classList.contains('is-open')) {
            closePanel();
        }
    });

    // Al pasar a escritorio el sidebar deja de existir: limpiar su estado
    listen(desktopQuery, 'change', function(e) {
        if (e.matches && panel.classList.contains('is-open')) {
            closePanel(false);
        }
    });

    // "Limpiar filtros" y el número de filtros marcados en el botón "Filtros"
    function updateFilterState() {
        const hasSearch = searchInput.value.trim() !== '';
        const checked = form.querySelectorAll('input[type="checkbox"]:checked').length;
        clearLink.hidden = !hasSearch && !checked;
        countBadge.hidden = !checked;
        countBadge.firstChild.textContent = checked;
    }

    function totalText(total) {
        return total === 1 ? '1 sector encontrado' : `${total} sectores encontrados`;
    }

    function currentUrl() {
        const params = new URLSearchParams(new FormData(form));
        [...new Set(params.keys())].forEach(key => {
            if (params.getAll(key).every(value => value === '')) params.delete(key);
        });
        const query = params.toString();
        return form.action + (query ? '?' + query : '');
    }

    let abortController = null;

    function loadResults(url, pushState = true, focusResults = false) {
        if (abortController) abortController.abort();
        abortController = new AbortController();
        const signal = abortController.signal;

        resultsContainer.setAttribute('aria-busy', 'true');
        resultsContainer.classList.add('is-loading');

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: signal,
        })
            .then(response => {
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                return response.json();
            })
            .then(data => {
                results.innerHTML = data.html;
                resultsCount.textContent = totalText(data.total);
                if (pushState) pushHistory(url);
                updateFilterState();
                // Al paginar, el link clickeado se reemplaza: el foco pasa al conteo para no caer al inicio
                if (focusResults) resultsCount.focus({ preventScroll: true });
            })
            .catch(error => {
                if (error.name === 'AbortError') return;
                console.error('Error al filtrar sectores:', error);
                showToast('No pudimos cargar los sectores. Inténtalo de nuevo.', 'error');
            })
            .finally(() => {
                if (!signal.aborted) {
                    resultsContainer.removeAttribute('aria-busy');
                    resultsContainer.classList.remove('is-loading');
                }
            });
    }

    let debounceTimer = null;
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => loadResults(currentUrl()), 300);
    });

    // En escritorio los checkboxes filtran en vivo; en móvil se aplican con
    // el botón "Aplicar filtros" (submit) y ahí se cierra el sidebar
    form.addEventListener('change', function(e) {
        if (e.target.matches('input[type="checkbox"]') && desktopQuery.matches) {
            loadResults(currentUrl());
        }
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        loadResults(currentUrl());
        if (panel.classList.contains('is-open')) {
            closePanel(false);
        }
    });

    // form.reset() no sirve: vuelve a los valores con que cargó la página (los filtros de la URL)
    clearLink.addEventListener('click', function(e) {
        e.preventDefault();
        searchInput.value = '';
        form.querySelectorAll('input[type="checkbox"]').forEach(checkbox => { checkbox.checked = false; });
        loadResults(currentUrl());
        if (panel.classList.contains('is-open')) {
            closePanel(false);
        }
    });

    // Paginación por AJAX (delegación: los links se re-renderizan con los resultados)
    resultsContainer.addEventListener('click', function(e) {
        const pageLink = e.target.closest('.pagination a');
        if (!pageLink) return;
        e.preventDefault();
        loadResults(pageLink.href, true, true);
        resultsContainer.scrollIntoView({ block: 'start' });
    });

    // Atrás/adelante lo maneja Turbo (cada filtro queda como una entrada suya del historial). Al volver, la página
    // puede venir de su caché: el formulario se alinea con la URL, que es la fuente de verdad
    const params = new URLSearchParams(window.location.search);
    searchInput.value = params.get('q') ?? '';
    form.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
        checkbox.checked = params.getAll(checkbox.name).includes(checkbox.value);
    });

    updateFilterState();
}

// Filtro por etiqueta de /blog: las píldoras y la paginación son links normales (sin JS
// recargan); con JS se cargan por fetch sin recargar y la URL queda compartible.
function initBlogTags() {
    const nav = document.querySelector('[data-blog-tags]');
    const container = document.querySelector('[data-blog-results-container]');
    if (!container) return;

    const results = container.querySelector('[data-blog-results]');
    const count = container.querySelector('[data-blog-count]');
    let abortController = null;

    // Marca la píldora de la etiqueta que trae la URL ("Todas" si no hay)
    function syncActiveTag(url) {
        if (!nav) return;
        const tag = new URL(url, window.location.origin).searchParams.get('etiqueta') || '';
        nav.querySelectorAll('.blog-tag').forEach(link => {
            const linkTag = new URL(link.href).searchParams.get('etiqueta') || '';
            const active = linkTag === tag;
            link.classList.toggle('is-active', active);
            active ? link.setAttribute('aria-current', 'true') : link.removeAttribute('aria-current');
        });
    }

    function loadEntries(url, { pushState = true, scroll = false, focus = false } = {}) {
        if (abortController) abortController.abort();
        abortController = new AbortController();
        const signal = abortController.signal;

        container.setAttribute('aria-busy', 'true');
        container.classList.add('is-loading');

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal })
            .then(response => {
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                return response.json();
            })
            .then(data => {
                results.innerHTML = data.html;
                count.textContent = data.status;
                syncActiveTag(url);
                if (pushState) pushHistory(url);
                if (scroll) container.scrollIntoView({ block: 'start' });
                // Al paginar, el link clickeado se reemplaza: el foco pasa al conteo para no caer al inicio
                if (focus) count.focus({ preventScroll: true });
            })
            .catch(error => {
                if (error.name === 'AbortError') return;
                console.error('Error al filtrar el blog:', error);
                showToast('No pudimos cargar los artículos. Inténtalo de nuevo.', 'error');
            })
            .finally(() => {
                if (!signal.aborted) {
                    container.removeAttribute('aria-busy');
                    container.classList.remove('is-loading');
                }
            });
    }

    nav?.addEventListener('click', function(e) {
        const link = e.target.closest('.blog-tag');
        if (!link || e.metaKey || e.ctrlKey || e.shiftKey) return; // abrir en otra pestaña sigue funcionando
        e.preventDefault();
        if (link.classList.contains('is-active')) return;
        loadEntries(link.href);
    });

    // Paginación (delegación: los links se re-renderizan con los resultados)
    results.addEventListener('click', function(e) {
        const pageLink = e.target.closest('.pagination a');
        if (!pageLink || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault();
        loadEntries(pageLink.href, { scroll: true, focus: true });
    });
    // Atrás/adelante lo maneja Turbo: cada etiqueta o página queda como una entrada suya del historial
}

// Lista de vías/boulders de una zona: buscar por nombre, filtrar por rango de grado y por banda de dificultad
// (las barras de la distribución) y ordenar, todo en el cliente.
// El grado se ordena y filtra por data-grade (dificultad, escala común de la disciplina); sin grado va al final.
function initClimbList() {
    const table = document.querySelector('[data-climb-list]');
    if (!table) return;

    const tools = document.querySelector('[data-climb-tools]');
    const search = tools.querySelector('[data-climb-search]');
    const sort = tools.querySelector('[data-climb-sort]');
    const min = tools.querySelector('[data-climb-min]');
    const max = tools.querySelector('[data-climb-max]');
    const bands = [...document.querySelectorAll('[data-climb-band]')];
    const bandHint = document.querySelector('[data-climb-band-hint]');
    const clear = document.querySelector('[data-climb-clear]');
    const count = document.querySelector('[data-climb-count]');
    const empty = document.querySelector('[data-climb-empty]');
    const tbody = table.tBodies[0];
    const rows = [...tbody.rows];
    const { singular, plural } = table.dataset;
    let activeBand = null;

    tools.hidden = false; // sin JS la barra no sirve: se muestra solo con JS
    bands.forEach(button => { button.disabled = button.dataset.count === '0'; });
    if (bandHint && bands.some(button => !button.disabled)) bandHint.hidden = false;

    const byName = (a, b) => a.dataset.name.localeCompare(b.dataset.name, 'es');
    // Sin línea / sin grado al final
    const byNumber = key => (a, b) => {
        const x = a.dataset[key] === '' ? Infinity : Number(a.dataset[key]);
        const y = b.dataset[key] === '' ? Infinity : Number(b.dataset[key]);
        return x - y || byName(a, b);
    };
    const sorters = {
        line: byNumber('line'),
        grade: byNumber('grade'),
        'grade-desc': (a, b) => byNumber('grade')(b, a),
        name: byName,
    };

    function matches(row, term, from, to) {
        if (term && !row.dataset.name.includes(term)) return false;
        if (activeBand && row.dataset.band !== activeBand) return false;
        if (from === null && to === null) return true;
        if (row.dataset.grade === '') return false; // con rango, "sin grado" queda fuera
        const grade = Number(row.dataset.grade);
        return (from === null || grade >= from) && (to === null || grade <= to);
    }

    function update() {
        const term = search.value.trim().toLowerCase();
        let from = min?.value ? Number(min.value) : null;
        let to = max?.value ? Number(max.value) : null;
        if (from !== null && to !== null && from > to) [from, to] = [to, from]; // "desde" mayor que "hasta": se invierte
        const sorted = [...rows].sort(sorters[sort.value] || sorters.line);
        let visible = 0;

        sorted.forEach(row => {
            const match = matches(row, term, from, to);
            row.hidden = !match;
            if (match) visible++;
            tbody.appendChild(row); // reordena sin recrear las filas
        });

        const filtered = Boolean(term || activeBand || from !== null || to !== null);
        count.textContent = filtered
            ? `${visible} de ${rows.length} ${rows.length === 1 ? singular : plural}`
            : `${visible} ${visible === 1 ? singular : plural}`;
        empty.hidden = visible > 0;
        if (clear) clear.hidden = !filtered;
    }

    bands.forEach(button => button.addEventListener('click', () => {
        activeBand = activeBand === button.dataset.climbBand ? null : button.dataset.climbBand;
        bands.forEach(other => other.setAttribute('aria-pressed', String(other.dataset.climbBand === activeBand)));
        update();
    }));

    clear?.addEventListener('click', () => {
        search.value = '';
        if (min) min.value = '';
        if (max) max.value = '';
        activeBand = null;
        bands.forEach(button => button.setAttribute('aria-pressed', 'false'));
        update();
        search.focus();
    });

    search.addEventListener('input', update);
    [sort, min, max].forEach(select => select?.addEventListener('change', update));
}

// Borrar comentarios y respuestas con un diálogo propio (partials/confirm-dialog), sin SweetAlert ni jQuery.
// Confirma → DELETE por fetch → quita el elemento, actualiza los conteos y muestra un toast.
function initCommentDelete() {
    const section = document.querySelector('[data-comments]');
    if (!section || !document.querySelector('[data-confirm-dialog]')) return;

    const count = section.querySelector('[data-comments-count]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const confirmDelete = openConfirmDialog;

    function updateTotal(removed) {
        const current = parseInt(count.textContent.replace(/\D/g, ''), 10) || 0;
        count.textContent = `(${Math.max(current - removed, 0)})`;
    }

    // Tras borrar una respuesta: actualiza "Ver N respuestas" (o lo quita si no quedan)
    function updateReplies(comment) {
        const container = comment.querySelector('.reply-container');
        const toggle = comment.querySelector('.show-replies');
        const remaining = container ? container.querySelectorAll('.reply').length : 0;
        if (!toggle) return;
        if (remaining === 0) {
            toggle.remove();
            container?.remove();
            return;
        }
        const label = [...toggle.childNodes].find(node => node.nodeType === Node.TEXT_NODE && node.textContent.trim());
        if (label) label.textContent = remaining === 1 ? ' Ver 1 respuesta ' : ` Ver ${remaining} respuestas `;
    }

    listen(document, 'click', async function(e) {
        const button = e.target.closest('.delete-comment-btn, .delete-reply-btn');
        if (!button) return;
        e.preventDefault();

        const isReply = button.classList.contains('delete-reply-btn');
        const item = button.closest(isReply ? '.reply' : '.comment');
        const replies = isReply ? 0 : item.querySelectorAll('.reply').length;
        // Moderación borrando un comentario ajeno (data-moderation): va a la papelera y se puede restaurar
        const undo = button.hasAttribute('data-moderation')
            ? 'Irá a la papelera de moderación, desde donde se puede restaurar.'
            : 'No podrás deshacer esta acción.';

        const confirmed = await confirmDelete(isReply
            ? { heading: '¿Eliminar esta respuesta?', body: undo, action: 'Eliminar respuesta' }
            : {
                heading: '¿Eliminar este comentario?',
                body: replies
                    ? `Se ocultará junto con ${replies === 1 ? 'su respuesta' : `sus ${replies} respuestas`}. ${undo}`
                    : undo,
                action: 'Eliminar comentario',
            });
        if (!confirmed) return;

        try {
            // El botón es el submit de un formulario DELETE real (sin JS funciona igual)
            const response = await fetch(button.form.action, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || data.status !== 'success') {
                throw new Error(data.message || 'No pudimos eliminarlo. Inténtalo de nuevo.');
            }

            const comment = isReply ? item.closest('.comment') : null;
            item.remove();
            updateTotal(1 + replies);
            if (comment) updateReplies(comment);

            // El botón que abrió el diálogo ya no existe: el foco vuelve al título de la sección
            section.querySelector('#comments-title').focus();
            showToast(isReply ? 'Respuesta eliminada.' : 'Comentario eliminado.');
        } catch (error) {
            showToast(error.message, 'error');
        }
    });
}

// Diálogo de confirmación compartido (partials/confirm-dialog). Devuelve una promesa: true si confirma.
// icon: Material Symbol del diálogo; tone 'primary' para acciones que no destruyen (p. ej. cambiar un rol)
function openConfirmDialog({ heading, body, action, icon = 'delete', tone = 'danger' }) {
    const dialog = document.querySelector('[data-confirm-dialog]');
    if (!dialog) return Promise.resolve(window.confirm(heading));

    const accept = dialog.querySelector('[data-confirm-accept]');
    dialog.querySelector('[data-confirm-title]').textContent = heading;
    dialog.querySelector('[data-confirm-text]').textContent = body;
    dialog.querySelector('.confirm-dialog-icon').textContent = icon;
    dialog.querySelector('.confirm-dialog-icon').classList.toggle('is-primary', tone === 'primary');
    accept.textContent = action;
    accept.classList.toggle('button-danger', tone !== 'primary');
    accept.classList.toggle('button-primary', tone === 'primary');
    dialog.returnValue = '';

    // Clic fuera de la caja (en el backdrop) = cancelar (se registra una sola vez)
    if (!dialog.dataset.backdropReady) {
        dialog.addEventListener('click', e => {
            if (e.target === dialog) dialog.close('cancel');
        });
        dialog.dataset.backdropReady = 'true';
    }

    dialog.showModal();
    return new Promise(resolve => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
    });
}

// Formularios que piden confirmación (p. ej. enviar a la papelera): <form data-confirm data-confirm-title=…>
function initConfirmForms() {
    listen(document, 'submit', async function(e) {
        const form = e.target.closest('form[data-confirm]');
        if (!form || form.dataset.confirmed === 'true') return;
        e.preventDefault();

        const confirmed = await openConfirmDialog({
            heading: form.dataset.confirmTitle || '¿Confirmas esta acción?',
            body: form.dataset.confirmText || '',
            action: form.dataset.confirmAction || 'Confirmar',
            icon: form.dataset.confirmIcon,
            tone: form.dataset.confirmTone,
        });
        if (!confirmed) return;

        form.dataset.confirmed = 'true';
        form.requestSubmit();
    });
}

// Menú del panel /admin en móvil (layouts/panel): el botón [data-panel-nav-toggle] abre y cierra la lista
// completa de secciones. `is-ready` activa el estado cerrado en CSS: sin JS el menú queda abierto.
function initPanelNav() {
    const nav = document.querySelector('[data-panel-nav]');
    const toggle = nav?.querySelector('[data-panel-nav-toggle]');
    if (!toggle) return;

    nav.classList.add('is-ready');

    const icon = toggle.querySelector('[data-panel-nav-icon]');
    const setOpen = open => {
        nav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open);
        icon.textContent = open ? 'close' : 'menu'; // Material Symbols usa ligaduras
    };

    toggle.addEventListener('click', () => setOpen(!nav.classList.contains('is-open')));
    nav.addEventListener('keydown', e => {
        if (e.key === 'Escape' && nav.classList.contains('is-open')) {
            setOpen(false);
            toggle.focus();
        }
    });
}

// Menú de usuario del header (partials/user-menu): desde tablet el botón abre y cierra la lista de accesos.
// Cierra con Escape (devuelve el foco al botón), con clic afuera o cuando el foco sale del menú; flechas
// arriba/abajo recorren los ítems. `is-ready` activa el estado cerrado en CSS: sin JS queda abierto.
function initUserMenu() {
    const menu = document.querySelector('[data-user-menu]');
    if (!menu) return;

    const toggle = menu.querySelector('[data-user-menu-toggle]');
    const links = [...menu.querySelectorAll('[data-user-menu-list] a, [data-user-menu-list] button')];
    const isOpen = () => menu.classList.contains('is-open');
    const setOpen = open => {
        menu.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    menu.classList.add('is-ready');
    setOpen(false);

    toggle.addEventListener('click', () => setOpen(!isOpen()));

    listen(document, 'click', e => {
        if (isOpen() && !menu.contains(e.target)) setOpen(false);
    });
    menu.addEventListener('focusout', e => {
        if (isOpen() && !menu.contains(e.relatedTarget)) setOpen(false);
    });

    menu.addEventListener('keydown', e => {
        if (e.key === 'Escape' && isOpen()) {
            e.preventDefault();
            setOpen(false);
            toggle.focus();
            return;
        }
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
        // Solo con el popover (desde tablet); en móvil la lista es una columna normal
        if (getComputedStyle(toggle).display === 'none') return;
        e.preventDefault();
        if (!isOpen()) setOpen(true);
        const index = links.indexOf(document.activeElement);
        const next = e.key === 'ArrowDown'
            ? (index + 1) % links.length
            : (index <= 0 ? links.length - 1 : index - 1);
        links[next].focus();
    });
}

// Diálogo "Editar rol" (admin/users/partials/role-dialog): los botones con data-role-edit lo abren
// y rellenan el action del form, el nombre del usuario y el rol actual. Sin JS, el botón lleva al detalle.
function initRoleDialog() {
    const dialog = document.querySelector('[data-role-dialog]');
    if (!dialog) return;

    const form = dialog.querySelector('[data-role-form]');
    const select = dialog.querySelector('[data-role-select]');

    listen(document, 'click', function(e) {
        const button = e.target.closest('[data-role-edit]');
        if (!button) return;
        e.preventDefault();

        form.action = button.dataset.roleUrl;
        dialog.querySelector('[data-role-user]').textContent = button.dataset.roleUser;
        select.value = button.dataset.roleCurrent;
        dialog.showModal();
        select.focus();
    });

    dialog.querySelector('[data-role-cancel]').addEventListener('click', () => dialog.close());
    // Clic en el backdrop = cancelar
    dialog.addEventListener('click', e => {
        if (e.target === dialog) dialog.close();
    });
}

// Diálogo "Fusionar etiqueta" (admin/tags/index): los botones [data-tag-merge] lo abren con el action del form
// y el nombre de la etiqueta; en el select se deshabilita la propia etiqueta (no se fusiona consigo misma).
function initTagMergeDialog() {
    const dialog = document.querySelector('[data-tag-merge-dialog]');
    if (!dialog) return;

    const form = dialog.querySelector('[data-tag-merge-form]');
    const select = dialog.querySelector('[data-tag-merge-select]');

    listen(document, 'click', function(e) {
        const button = e.target.closest('[data-tag-merge]');
        if (!button) return;
        e.preventDefault();

        form.action = button.dataset.tagMergeUrl;
        dialog.querySelector('[data-tag-merge-source]').textContent = `«${button.dataset.tagMergeName}»`;
        [...select.options].forEach(option => {
            option.disabled = option.value === '' || option.value === button.dataset.tagMergeId;
        });
        select.value = '';
        dialog.showModal();
        select.focus();
    });

    dialog.querySelector('[data-tag-merge-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', e => {
        if (e.target === dialog) dialog.close();
    });
}

// Campo de etiquetas del artículo (blog/form): chips + sugerencias del pool (GET data-suggest-url).
// Sin JS es un texto separado por comas (name="entry[tags]"); al mejorarlo, ese texto se vuelve chips con
// hidden entry[tags][] y el input pierde el name. Al elegir o escribir una etiqueta que ya existe (aunque
// cambien mayúsculas o tildes) se usa la del pool; si hay parecidas (plural, typo) se sugieren primero.
function initTagInput() {
    const field = document.querySelector('[data-tag-input]');
    if (!field) return;

    const input = field.querySelector('[data-tag-text]');
    const chips = field.querySelector('[data-tag-chips]');
    const listbox = field.querySelector('[data-tag-listbox]');
    const status = field.querySelector('[data-tag-status]');
    const max = Number(field.dataset.max) || 8;
    const fieldName = field.dataset.fieldName;
    let options = [];
    let active = -1;
    let timer = null;
    let abortController = null;

    // Igual que Str::slug en el servidor (suficiente para no repetir chips)
    const slugify = text => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    const normalize = text => text.replace(/\s+/g, ' ').trim().toLowerCase();
    const selected = () => [...chips.querySelectorAll('[data-tag-slug]')].map(chip => chip.dataset.tagSlug);

    function announce(message) {
        status.textContent = message;
    }

    function addTag(name) {
        name = normalize(name);
        const slug = slugify(name);
        if (!slug) return;
        if (selected().includes(slug)) {
            announce(`«${name}» ya está agregada.`);
            return;
        }
        if (selected().length >= max) {
            announce(`Puedes usar hasta ${max} etiquetas.`);
            return;
        }

        const chip = document.createElement('li');
        chip.className = 'tag-chip';
        chip.dataset.tagSlug = slug;
        const label = document.createElement('span');
        label.textContent = name;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'tag-chip-remove';
        remove.setAttribute('aria-label', `Quitar ${name}`);
        remove.innerHTML = '<span class="material-symbols-rounded" aria-hidden="true">close</span>';
        remove.addEventListener('click', () => {
            chip.remove();
            announce(`Etiqueta «${name}» quitada.`);
            input.focus();
        });
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = fieldName;
        hidden.value = name;
        chip.append(label, remove, hidden);
        chips.append(chip);
        announce(`Etiqueta «${name}» agregada.`);
    }

    function close() {
        listbox.hidden = true;
        listbox.innerHTML = '';
        options = [];
        active = -1;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    }

    function highlight(index) {
        active = index;
        listbox.querySelectorAll('[role="option"]').forEach((option, i) => {
            option.setAttribute('aria-selected', i === index ? 'true' : 'false');
            if (i === index) {
                input.setAttribute('aria-activedescendant', option.id);
                option.scrollIntoView({ block: 'nearest' });
            }
        });
        if (index < 0) input.removeAttribute('aria-activedescendant');
    }

    function choose(index) {
        const option = options[index];
        if (!option) return;
        addTag(option.name);
        input.value = '';
        close();
        input.focus();
    }

    // Opciones: "¿Quisiste decir…?" (parecidas), coincidencias del pool y "Crear «x»" si no existe
    function render(data, term) {
        const taken = selected();
        const seen = new Set();
        options = [];
        const push = (name, kind, count = null) => {
            const slug = slugify(name);
            if (!slug || taken.includes(slug) || seen.has(slug)) return;
            seen.add(slug);
            options.push({ name, kind, count });
        };

        if (data.exact) push(data.exact.name, 'exact', data.exact.count);
        (data.similar || []).forEach(tag => push(tag.name, 'similar'));
        (data.matches || []).forEach(tag => push(tag.name, 'match', tag.count));
        if (term && !data.exact) push(term, 'create');

        listbox.innerHTML = '';
        if (!options.length) {
            close();
            return;
        }

        options.forEach((option, i) => {
            const li = document.createElement('li');
            li.id = `tag-option-${i}`;
            li.setAttribute('role', 'option');
            li.className = `tag-option tag-option--${option.kind}`;
            const text = document.createElement('span');
            text.className = 'tag-option-text';
            text.textContent = {
                create: `Crear «${normalize(option.name)}»`,
                similar: `¿Quisiste decir «${option.name}»?`,
            }[option.kind] || option.name;
            li.append(text);
            if (option.count !== null && option.count !== undefined) {
                const count = document.createElement('span');
                count.className = 'tag-option-count';
                count.textContent = `${option.count} ${option.count === 1 ? 'artículo' : 'artículos'}`;
                li.append(count);
            }
            // mousedown: elegir antes de que el blur del input cierre la lista
            li.addEventListener('mousedown', e => {
                e.preventDefault();
                choose(i);
            });
            listbox.append(li);
        });

        listbox.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        // Resaltada por defecto solo la que ya existe: si no existe, Enter agrega lo escrito tal cual
        // (las parecidas se ven arriba como sugerencia, sin imponerlas; el servidor igual reutiliza si coincide)
        highlight(options[0].kind === 'exact' ? 0 : -1);
        announce(`${options.length} ${options.length === 1 ? 'sugerencia' : 'sugerencias'}.`);
    }

    function suggest() {
        const term = normalize(input.value.replace(/,/g, ''));
        if (abortController) abortController.abort();
        abortController = new AbortController();

        const url = new URL(field.dataset.suggestUrl, window.location.origin);
        url.searchParams.set('q', term);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: abortController.signal })
            .then(response => {
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                return response.json();
            })
            .then(data => render(data, term))
            .catch(error => {
                // Sin sugerencias (red caída): se puede seguir creando con Enter
                if (error.name !== 'AbortError') close();
            });
    }

    // Enter sin opción resaltada: agrega lo escrito (el servidor lo cruza con el pool al guardar)
    function commitTyped() {
        const term = normalize(input.value.replace(/,/g, ''));
        if (!term) return;
        if (active >= 0 && options[active]) {
            choose(active);
            return;
        }
        addTag(term);
        input.value = '';
        close();
    }

    // Mejora progresiva: el texto "a, b, c" del servidor pasa a chips
    input.value.split(',').forEach(name => addTag(name));
    input.value = '';
    announce('');
    input.removeAttribute('name');
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-controls', listbox.id);
    field.classList.add('is-enhanced');

    // Clic en el recuadro (fuera de una chip) enfoca el input
    field.querySelector('[data-tag-control]').addEventListener('click', e => {
        if (!e.target.closest('button')) input.focus();
    });

    input.addEventListener('input', () => {
        if (input.value.includes(',')) {
            input.value.split(',').slice(0, -1).forEach(name => addTag(name));
            input.value = input.value.split(',').pop();
        }
        clearTimeout(timer);
        timer = setTimeout(suggest, 200);
    });
    input.addEventListener('focus', () => {
        if (!input.value) suggest();
    });
    input.addEventListener('blur', () => setTimeout(close, 100));

    input.addEventListener('keydown', e => {
        const open = !listbox.hidden && options.length;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!open) return suggest();
            highlight((active + 1) % options.length);
        } else if (e.key === 'ArrowUp' && open) {
            e.preventDefault();
            highlight(active <= 0 ? options.length - 1 : active - 1);
        } else if (e.key === 'Enter') {
            // Nunca envía el formulario desde este campo
            e.preventDefault();
            if (open && active >= 0) choose(active);
            else commitTyped();
        } else if (e.key === 'Escape' && open) {
            e.preventDefault();
            close();
        } else if (e.key === 'Backspace' && !input.value) {
            const last = chips.lastElementChild;
            if (last) {
                last.remove();
                announce(`Etiqueta «${last.querySelector('span').textContent}» quitada.`);
            }
        }
    });

    // Lo escrito sin confirmar también cuenta al enviar
    input.form.addEventListener('submit', () => {
        if (normalize(input.value)) addTag(input.value);
    });
}

// Diálogo "Revertir cambio" (community/partials/revert-dialog): los botones [data-revert-open] lo abren con el
// contenido de su <template> (un checkbox por campo y los campos que se editaron después). Al confirmar, los campos
// marcados viajan como fields[] en el form del botón. Sin JS el botón envía el form y se revierte todo lo posible.
function initRevertDialog() {
    const dialog = document.querySelector('[data-revert-dialog]');
    if (!dialog) return;

    const content = dialog.querySelector('[data-revert-dialog-content]');
    const title = dialog.querySelector('[data-revert-dialog-title]');
    const subject = dialog.querySelector('[data-revert-dialog-subject]');
    const icon = dialog.querySelector('[data-revert-dialog-icon]');
    const submit = dialog.querySelector('[data-revert-submit]');
    let form = null;

    const sync = () => {
        submit.disabled = !content.querySelector('[data-revert-field]:checked');
    };

    listen(document, 'click', function(e) {
        const button = e.target.closest('[data-revert-open]');
        if (!button) return;
        e.preventDefault();

        form = button.closest('form');
        content.replaceChildren(form.querySelector('[data-revert-template]').content.cloneNode(true));
        title.textContent = button.dataset.revertTitle;
        subject.textContent = button.dataset.revertSubject;
        icon.textContent = button.dataset.revertIcon;
        submit.textContent = button.dataset.revertAction;
        sync();
        dialog.showModal();
        content.querySelector('[data-revert-field]')?.focus();
    });

    content.addEventListener('change', sync);

    submit.addEventListener('click', function() {
        if (!form || submit.disabled) return;
        form.querySelectorAll('input[data-revert-selected]').forEach(input => input.remove());
        content.querySelectorAll('[data-revert-field]:checked').forEach(checkbox => {
            const input = document.createElement('input');
            Object.assign(input, { type: 'hidden', name: 'fields[]', value: checkbox.value });
            input.dataset.revertSelected = '';
            form.appendChild(input);
        });
        submit.disabled = true; // evita doble envío
        dialog.close();
        form.submit();
    });

    dialog.querySelector('[data-revert-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', e => {
        if (e.target === dialog) dialog.close();
    });
}

// Diálogo crear/editar de los catálogos del panel (components/catalog-dialog): [data-catalog-new] y
// [data-catalog-edit] lo abren y rellenan action, método, título y campos (data-catalog-values: JSON
// {campo: valor}). Si la validación falla, la página vuelve con data-catalog-open y se reabre con lo escrito.
function initCatalogDialog() {
    const dialog = document.querySelector('[data-catalog-dialog]');
    if (!dialog) return;

    const form = dialog.querySelector('[data-catalog-form]');
    const method = dialog.querySelector('[data-catalog-method]');
    const urlInput = dialog.querySelector('[data-catalog-url]');
    const title = dialog.querySelector('[data-catalog-title]');
    const submit = dialog.querySelector('[data-catalog-submit]');
    const fields = [...form.querySelectorAll('input:not([type="hidden"]), select, textarea')];
    const firstField = () => fields.find(field => !field.disabled);

    const clearErrors = () => {
        dialog.querySelectorAll('.field-error').forEach(error => error.remove());
        fields.forEach(field => field.removeAttribute('aria-invalid'));
    };

    listen(document, 'click', function(e) {
        const button = e.target.closest('[data-catalog-new], [data-catalog-edit]');
        if (!button) return;
        e.preventDefault();

        const editing = button.hasAttribute('data-catalog-edit');
        const values = JSON.parse(button.dataset.catalogValues || '{}');
        clearErrors();
        form.action = editing ? button.dataset.catalogUrl : dialog.dataset.storeUrl;
        method.disabled = !editing;
        urlInput.value = editing ? button.dataset.catalogUrl : '';
        title.textContent = editing ? dialog.dataset.titleEdit : dialog.dataset.titleNew;
        submit.textContent = editing ? dialog.dataset.submitEdit : dialog.dataset.submitNew;
        fields.forEach(field => {
            // Checkboxes de grupo (name="permisos[]"): se marcan según el array values['permisos']
            if (field.type === 'checkbox' && field.name.endsWith('[]')) {
                field.checked = (values[field.name.slice(0, -2)] || []).includes(field.value);
                return;
            }
            field.value = values[field.name] ?? (field.tagName === 'SELECT' ? field.options[0]?.value ?? '' : '');
        });
        dialog.showModal();
        firstField()?.focus();
    });

    dialog.querySelector('[data-catalog-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', e => {
        if (e.target === dialog) dialog.close();
    });

    if (dialog.hasAttribute('data-catalog-open')) {
        dialog.showModal();
        firstField()?.focus();
    }
}

// Diálogo de reporte (partials/report-dialog): los botones con data-report-url lo abren;
// el action del form y el nombre del contenido se rellenan desde los data-* del botón.
// El form hace POST normal: si la validación falla, la página vuelve con data-report-open y los
// errores, y el diálogo se reabre solo. "Otro" vuelve obligatorios los detalles; contador n/500.
function initReportDialog() {
    const dialog = document.querySelector('[data-report-dialog]');
    if (!dialog) return;

    const form = dialog.querySelector('[data-report-form]');
    const subject = dialog.querySelector('[data-report-subject]');
    const subjectInput = dialog.querySelector('[data-report-subject-input]');
    const details = dialog.querySelector('[data-report-details]');
    const detailsHint = dialog.querySelector('[data-report-details-hint]');
    const count = dialog.querySelector('[data-report-count]');
    let trigger = null;

    const syncDetails = () => {
        const other = dialog.querySelector('[data-report-other]')?.checked;
        details.required = Boolean(other);
        detailsHint.textContent = other ? '(obligatorio)' : '(opcional)';
        count.textContent = `${details.value.length}/${details.maxLength}`;
    };

    // Al cerrar se limpian los errores de un envío anterior (vienen del servidor)
    const clearErrors = () => {
        dialog.querySelectorAll('.field-error').forEach(error => error.remove());
        details.removeAttribute('aria-invalid');
        details.setAttribute('aria-describedby', count.id);
        dialog.querySelector('.report-reasons')?.removeAttribute('aria-describedby');
    };

    // Delegación: los botones de reportar están en listas que se re-renderizan (vías, comentarios)
    listen(document, 'click', function(e) {
        const button = e.target.closest('[data-report-url]');
        if (!button) return;
        e.preventDefault();

        trigger = button;
        form.action = button.dataset.reportUrl;
        subject.textContent = button.dataset.reportSubject || '';
        subjectInput.value = button.dataset.reportSubject || '';
        syncDetails();
        dialog.showModal();
    });

    form.addEventListener('change', syncDetails);
    details.addEventListener('input', syncDetails);

    dialog.querySelector('[data-report-cancel]').addEventListener('click', function() {
        dialog.close();
    });

    // Clic fuera de la caja (en el backdrop) = cancelar
    dialog.addEventListener('click', function(e) {
        if (e.target === dialog) dialog.close();
    });

    dialog.addEventListener('close', function() {
        // A mano y no con form.reset(): tras un error, los valores "por defecto" son los del envío fallido
        form.querySelectorAll('input[name="reason"]').forEach(radio => { radio.checked = false; });
        details.value = '';
        clearErrors();
        syncDetails();
        trigger?.focus();
        trigger = null;
    });

    // Vuelve de un envío con errores: reabrir con lo escrito y el foco en el primer error
    if (dialog.hasAttribute('data-report-open')) {
        syncDetails();
        dialog.showModal();
        const firstInvalid = dialog.querySelector('.report-reasons[aria-describedby] input, [aria-invalid="true"]');
        firstInvalid?.focus();
    }
}

// Editor de texto enriquecido (Quill 2, solo en los formularios de edición comunitaria).
// Sin Quill (no cargó o sin JS) queda el textarea normal. Quill se descarga solo en las páginas que lo usan.
async function initRichText() {
    const fields = document.querySelectorAll('[data-rich-text]');
    if (!fields.length) return;

    let Quill;
    try {
        Quill = await loadQuill();
    } catch (error) {
        console.error('No se pudo cargar el editor de texto:', error);
        return;
    }

    fields.forEach(field => {
        const editorEl = field.querySelector('[data-rich-text-editor]');
        const input = field.querySelector('[data-rich-text-input]');

        const quill = new Quill(editorEl, {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ header: [2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['blockquote', 'link'],
                    ['clean'],
                ],
            },
        });
        if (input.value.trim()) {
            quill.clipboard.dangerouslyPasteHTML(input.value);
        }

        // Accesibilidad: el área editable toma la etiqueta del campo
        const editable = editorEl.querySelector('.ql-editor');
        editable.setAttribute('role', 'textbox');
        editable.setAttribute('aria-multiline', 'true');
        editable.setAttribute('aria-labelledby', editorEl.dataset.labelledby);
        if (input.getAttribute('aria-describedby')) {
            editable.setAttribute('aria-describedby', input.getAttribute('aria-describedby'));
        }
        if (editorEl.hasAttribute('data-invalid')) {
            editable.setAttribute('aria-invalid', 'true');
        }

        input.hidden = true;
        field.classList.add('is-enhanced');

        // getSemanticHTML() y no root.innerHTML: el HTML interno de Quill 2 trae <span class="ql-ui">
        // y guarda las viñetas como <ol><li data-list="bullet">. Vacío ("<p><br></p>") se envía como ""
        // para que valide "obligatorio".
        input.form.addEventListener('submit', () => {
            input.value = quill.getText().trim() === '' ? '' : quill.getSemanticHTML();
        });
    });
}

// Vista previa de la foto elegida (community/partials/image-field). Con JS, la foto se achica en el navegador a 2400 px
// (resources/js/images/downscale.js) y reemplaza a la original en el input; mientras tanto no se puede enviar el formulario.
function initImagePreview() {
    const formatMb = (bytes) => `${(bytes / 1024 / 1024).toLocaleString('es-CL', { maximumFractionDigits: 1 })} MB`;

    document.querySelectorAll('[data-image-field]').forEach(field => {
        const input = field.querySelector('[data-image-input]');
        const preview = field.querySelector('[data-image-preview]');
        const empty = field.querySelector('[data-image-empty]');
        const status = field.querySelector('[data-image-status]');
        const errorBox = field.querySelector('[data-image-error]');
        const errorText = field.querySelector('[data-image-error-text]');
        const warningBox = field.querySelector('[data-image-warning]');
        const warningText = field.querySelector('[data-image-warning-text]');
        const recommendedWidth = Number(input.dataset.recommendedWidth) || 0;
        const maxBytes = Number(input.dataset.maxBytes) || 5 * 1024 * 1024;
        const original = preview.getAttribute('src');
        const form = input.form;
        let objectUrl = null;
        let pending = null;

        // Muestra u oculta un mensaje del campo y lo enlaza (o desenlaza) en aria-describedby del input
        const toggleMessage = (box, textNode, message) => {
            textNode.textContent = message;
            box.hidden = !message;
            const ids = new Set((input.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
            message ? ids.add(box.id) : ids.delete(box.id);
            input.setAttribute('aria-describedby', [...ids].join(' '));
        };
        const showError = (message) => {
            toggleMessage(errorBox, errorText, message);
            input.setAttribute('aria-invalid', message ? 'true' : 'false');
        };
        const showWarning = (message) => toggleMessage(warningBox, warningText, message);

        // Si se envía mientras se optimiza, se espera y se envía después
        form?.addEventListener('submit', (event) => {
            if (!pending) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            pending.then(() => form.requestSubmit());
        }, true);

        input.addEventListener('change', () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            showError('');
            showWarning('');
            status.textContent = '';
            const file = input.files[0];
            if (!file) {
                preview.src = original;
                preview.hidden = !original;
                empty.hidden = !!original;
                return;
            }
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
            preview.hidden = false;
            empty.hidden = true;

            field.setAttribute('aria-busy', 'true');
            status.textContent = 'Optimizando foto…';
            pending = downscaleImage(file).then(({ file: result, width, height, sourceWidth, changed }) => {
                if (changed) {
                    const transfer = new DataTransfer();
                    transfer.items.add(result);
                    input.files = transfer.files; // no dispara "change"
                }
                status.textContent = width
                    ? `Lista: ${width} × ${height} px, ${formatMb(result.size)}.`
                    : '';
                if (sourceWidth && recommendedWidth && sourceWidth < recommendedWidth) {
                    showWarning(`Esta foto mide ${sourceWidth} px de ancho: en pantallas grandes se verá borrosa. Si tienes la original del teléfono, mejor sube esa.`);
                }
                if (result.size > maxBytes) {
                    showError(`La foto pesa ${formatMb(result.size)} y el máximo es ${formatMb(maxBytes)}. Prueba con otra.`);
                }
            }).finally(() => {
                field.removeAttribute('aria-busy');
                pending = null;
            });
        });
    });
}

// Ubicación del sector: mapa Leaflet con marcador arrastrable, búsqueda de lugares (Nominatim)
// y región por geocodificación inversa (MapTiler). La región queda editable por si viene mal.
async function initLocationPicker(signal) {
    const picker = document.querySelector('[data-location-picker]');
    if (!picker) return;

    let L;
    try {
        L = await loadLeaflet();
    } catch (error) {
        console.error('No se pudo cargar el mapa:', error);
        return;
    }
    if (signal?.aborted || !picker.isConnected) return;

    const latInput = picker.querySelector('[data-location-lat]');
    const lngInput = picker.querySelector('[data-location-lng]');
    const regionInput = picker.querySelector('[data-location-region]');
    const search = picker.querySelector('[data-location-search]');
    const apiKey = picker.dataset.maptilerKey;

    const hasPoint = latInput.value !== '' && lngInput.value !== '';
    const start = hasPoint ? [Number(latInput.value), Number(lngInput.value)] : [-33.45, -70.66];

    const map = L.map(picker.querySelector('[data-location-map]')).setView(start, hasPoint ? 13 : 6);
    signal?.addEventListener('abort', () => map.remove(), { once: true });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
    }).addTo(map);

    let marker = hasPoint ? L.marker(start, { draggable: true }).addTo(map) : null;

    async function updateRegion(lat, lng) {
        if (!apiKey) return;
        try {
            const response = await fetch(`https://api.maptiler.com/geocoding/${lng},${lat}.json?key=${apiKey}&language=es`);
            const data = await response.json();
            const region = data.features?.find(feature => feature.place_type?.includes('region'))?.text;
            if (region) regionInput.value = region;
        } catch (error) {
            console.error('No se pudo obtener la región:', error);
        }
    }

    function setPoint(lat, lng, { pan = false } = {}) {
        lat = Number(lat).toFixed(8);
        lng = Number(lng).toFixed(8);
        latInput.value = lat;
        lngInput.value = lng;
        if (!marker) {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', () => {
                const point = marker.getLatLng();
                setPoint(point.lat, point.lng);
            });
        } else {
            marker.setLatLng([lat, lng]);
        }
        if (pan) map.setView([lat, lng], 14);
        updateRegion(lat, lng);
    }

    marker?.on('dragend', () => {
        const point = marker.getLatLng();
        setPoint(point.lat, point.lng);
    });
    map.on('click', e => setPoint(e.latlng.lat, e.latlng.lng));

    // Búsqueda con espera (Nominatim pide no consultar en cada tecla)
    let timer = null;
    search.addEventListener('keydown', e => {
        if (e.key === 'Enter') e.preventDefault();
    });
    search.addEventListener('input', () => {
        clearTimeout(timer);
        const query = search.value.trim();
        if (query.length < 4) return;
        timer = setTimeout(async () => {
            try {
                const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&accept-language=es&q=${encodeURIComponent(query)}`);
                const [place] = await response.json();
                if (place) setPoint(place.lat, place.lon, { pan: true });
            } catch (error) {
                console.error('No se pudo buscar el lugar:', error);
            }
        }, 700);
    });
}

