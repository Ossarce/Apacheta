// Con Turbo el documento no se recarga: cada página vuelve a correr sus init, y los listeners de document/window
// de la página anterior se acumularían. Dentro de un init, usa listen() para esos; los de elementos mueren con el body.

const handlers = [];
let controller = null;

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

document.addEventListener('turbo:load', startPage); // también en la primera carga
// Antes de que Turbo guarde la página en caché: sin mapas ni editores montados, que al volver se montarían dos veces
document.addEventListener('turbo:before-cache', endPage);
document.addEventListener('turbo:before-render', endPage);
