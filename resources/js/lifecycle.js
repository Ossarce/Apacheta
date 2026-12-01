// Ciclo de vida de cada página. Con navegación sin recarga (Turbo) el documento no se vuelve a cargar: el body
// cambia y el JS de la página nueva debe inicializarse de nuevo, sin acumular los listeners de la anterior.
//
// - onPage(fn): fn(signal) corre al cargar cada página.
// - listen(target, …): addEventListener atado a la página actual; se quita solo al salir de ella. Úsalo para
//   document, window y media queries dentro de un init. Los listeners sobre elementos de la página no lo necesitan:
//   mueren con su body. Fuera de un init (código de una sola vez) el listener queda para siempre.
// - pageSignal(): el AbortSignal de la página actual, para limpiar otras cosas (p. ej. map.remove()).

const handlers = [];
let controller = null;

// turbo:load corre en la primera carga y tras cada navegación
const PAGE_LOAD = 'turbo:load';

function startPage() {
    controller?.abort();
    controller = new AbortController();
    for (const fn of handlers) {
        try {
            fn(controller.signal);
        } catch (error) {
            // Un init roto no debe impedir que corran los demás
            console.error(error);
        }
    }
}

export function onPage(fn) {
    handlers.push(fn);
}

export function pageSignal() {
    return controller?.signal;
}

export function listen(target, type, handler, options = {}) {
    const opts = typeof options === 'boolean' ? { capture: options } : { ...options };
    if (controller) opts.signal = controller.signal;
    target.addEventListener(type, handler, opts);
}

function endPage() {
    controller?.abort();
}

document.addEventListener(PAGE_LOAD, startPage);
// Al salir de la página: antes de que Turbo guarde su copia en caché (así se guarda sin mapas ni editores ya
// montados, que al volver se montarían de nuevo) y, si no se guarda, antes de pintar la siguiente
document.addEventListener('turbo:before-cache', endPage);
document.addEventListener('turbo:before-render', endPage);
