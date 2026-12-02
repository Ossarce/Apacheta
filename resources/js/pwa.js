// beforeinstallprompt solo existe en Chrome, Edge y Samsung; en Safari (iOS/iPadOS/Mac) y Firefox se dan los pasos.

let installEvent = null;
const listeners = new Set();
const emit = () => listeners.forEach((fn) => fn());

export const supported = 'serviceWorker' in navigator;

export const standalone = () =>
    window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

// iPhone/iPad (en iPadOS el navegador se presenta como Mac con pantalla táctil)
export const isIos = () =>
    /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1);

export const canInstall = () => !!installEvent;

export function onInstallChange(fn) {
    listeners.add(fn);
    return () => listeners.delete(fn);
}

export async function promptInstall() {
    if (!installEvent) return false;
    const event = installEvent;
    installEvent = null;
    event.prompt();
    const { outcome } = await event.userChoice;
    emit();
    return outcome === 'accepted';
}

function platform() {
    const ua = navigator.userAgent;
    if (isIos()) {
        if (/CriOS/.test(ua)) return 'ios-chrome';
        if (/EdgiOS/.test(ua)) return 'ios-edge';
        if (/FxiOS/.test(ua)) return 'ios-firefox';
        if (/Safari/.test(ua) && !/(OPiOS|GSA|YaBrowser|DuckDuckGo)/.test(ua)) return 'ios-safari';
        return 'ios-otro';
    }
    if (/Android/.test(ua)) {
        if (/Firefox/.test(ua)) return 'android-firefox';
        if (/SamsungBrowser/.test(ua)) return 'android-samsung';
        return 'android';
    }
    if (/Firefox/.test(ua)) return 'desktop-firefox';
    if (/Macintosh/.test(ua) && /Safari/.test(ua) && !/(Chrome|Chromium|Edg)\//.test(ua)) return 'mac-safari';
    return 'otro';
}

// Trozos [texto, negrita?]. Desde iOS 16.4 cualquier navegador de iPhone/iPad puede agregarla; cambia dónde está
// Compartir.
export function installSteps() {
    const b = (text) => [text, true];
    const addToHome = [' y elige ', b('«Agregar a pantalla de inicio»'), '.'];
    switch (platform()) {
        case 'ios-safari': return ['Toca ', b('Compartir'), ' (el cuadrado con la flecha)', ...addToHome];
        case 'ios-chrome': return ['Toca ', b('Compartir'), ' en la barra de direcciones', ...addToHome];
        case 'ios-edge': return ['Abre el menú ', b('⋯'), ' de abajo, toca ', b('Compartir'), ...addToHome];
        case 'ios-firefox': return ['Abre el menú ', b('☰'), ', toca ', b('Compartir'), ...addToHome];
        case 'ios-otro': return ['Ábrela en Safari, toca ', b('Compartir'), ...addToHome];
        case 'android-firefox': return ['Abre el menú ', b('⋮'), ' y elige ', b('«Instalar»'), ' (o «Agregar a pantalla de inicio»).'];
        case 'android-samsung': return ['Abre el menú ', b('☰'), ' y elige ', b('«Agregar página a»'), ' → ', b('«Pantalla de inicio»'), '.'];
        case 'android': return ['Abre el menú ', b('⋮'), ' del navegador y elige ', b('«Instalar app»'), ' o ', b('«Agregar a pantalla de inicio»'), '.'];
        case 'mac-safari': return ['En el menú ', b('Archivo'), ' elige ', b('«Agregar al Dock»'), '.'];
        case 'desktop-firefox': return ['Firefox no instala apps en el computador. Guárdala en ', b('Marcadores'), ' o ábrela en Chrome o Edge para tenerla como app.'];
        default: return ['Busca ', b('«Instalar»'), ' o ', b('«Agregar a pantalla de inicio»'), ' en el menú del navegador.'];
    }
}

if (supported) {
    window.addEventListener('load', () => {
        // DOM Cloud sirve los .js con caché de 7 días: sin esto un service worker nuevo podría tardar en llegar
        navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' }).catch((error) => console.warn('No se pudo registrar el service worker:', error));
    });
}
window.addEventListener('beforeinstallprompt', (event) => {
    installEvent = event;
    emit();
});
window.addEventListener('appinstalled', () => {
    installEvent = null;
    emit();
});
