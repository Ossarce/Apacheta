// Editor del topo (community/topo-editor.blade.php). Sin librerías: SVG + pointer events (ratón, lápiz y dedo).
// Estado: una línea por vía ({points, markers, label, branch_of}), en coordenadas normalizadas 0–1 de la foto.
// Se guarda todo junto (PUT a urls.sync, TopoLineController@sync) con la versión que se recibió al abrir.
import { geometry, nearestSegment } from './geometry.js';
import { listen } from '../lifecycle.js';

const SVG_NS = 'http://www.w3.org/2000/svg';
const HANDLE_PX_FINE = 8;   // radio visible de los puntos en pantalla
const HANDLE_PX_COARSE = 6; // con el dedo el área táctil es aparte: un punto chico deja ver la línea en una foto angosta
const INSERT_PX = 11;       // un toque sobre el trazo, fuera del punto visible, agrega un punto en medio
// Radio para agarrar un punto antes que el trazo: un dedo que falla el punto por poco no debe agregar otro
const GRAB_PX_COARSE = 12;
const HIT_PX_FINE = 12;     // radio táctil con mouse/lápiz
const HIT_PX_COARSE = 24;   // radio táctil con el dedo (≥ 44 px de diámetro)
const SNAP_PX = 14;         // distancia para pegar el primer punto a otra línea
const DRAG_THRESHOLD = 5;   // px antes de considerar que un punto o el número se están arrastrando
// Tolerancia de un toque para agregar un punto: un dedo siempre tiembla un poco. Si se pasa, el toque se descarta
// (no agrega punto ni mueve la foto: dibujando, la foto queda quieta)
const TAP_TOLERANCE = { mouse: 6, pen: 8, touch: 14 };
const LONG_PRESS_MS = 550;  // mantener pulsado un punto (táctil) lo borra
const MAX_ZOOM = 8;

export function initTopoEditor() {
    const root = document.querySelector('[data-topo-editor]');
    const dataEl = document.getElementById('topo-editor-data');
    if (!root || !dataEl) return;
    createEditor(root, JSON.parse(dataEl.textContent));
}

function createEditor(root, data) {
    const { topo, urls, noun } = data;
    const W = topo.width;
    const H = topo.height;

    const $ = (selector) => root.querySelector(selector);
    const svg = $('[data-editor-svg]');
    const layers = {
        lines: $('[data-editor-lines]'),
        labels: $('[data-editor-labels]'),
        handles: $('[data-editor-handles]'),
    };
    const ui = {
        climbs: $('[data-editor-climbs]'),
        climbsEmpty: $('[data-editor-climbs-empty]'),
        hint: $('[data-editor-hint]'),
        status: $('[data-editor-status]'),
        save: $('[data-editor-save]'),
        undo: $('[data-editor-undo]'),
        redo: $('[data-editor-redo]'),
        linePanel: $('[data-editor-line-panel]'),
        lineTitle: $('[data-editor-line-title]'),
        markerStart: $('[data-editor-marker="start"]'),
        markerEnd: $('[data-editor-marker="end"]'),
        branch: $('[data-editor-branch]'),
        hidden: $('[data-editor-hidden]'),
        deletePoint: $('[data-editor-delete-point]'),
        pointBar: $('[data-editor-point-bar]'),
        pointStatus: $('[data-editor-point-status]'),
        resetLabel: $('[data-editor-reset-label]'),
        removeLine: $('[data-editor-remove-line]'),
        climbFields: [...root.querySelectorAll('[data-editor-climb-field]')],
        newClimb: $('[data-editor-new-climb]'),
        quickForm: $('[data-editor-quick-form]'),
        quickCancel: $('[data-editor-quick-cancel]'),
        quickError: $('[data-editor-quick-error]'),
        quickErrorText: $('[data-editor-quick-error-text]'),
    };

    // --- Estado ---
    const climbs = new Map(data.climbs.map((climb) => [climb.id, climb]));
    let lines = new Map(data.lines.map((line) => [line.climb_id, normalizeLine(line)]));
    let version = data.version;
    let selected = climbs.has(data.selected) ? data.selected : null;
    let selectedPoint = null;
    // Datos editados de vías (nombre, N°, grado) aún sin guardar: id → {name, line, grade_id}
    let drafts = new Map();
    let savedSnapshot = serialize();
    const undoStack = [];
    const redoStack = [];
    let view = { x: 0, y: 0, w: W, h: H };
    const coarsePointer = window.matchMedia('(pointer: coarse)');
    // En una columna (móvil/tablet) la lista queda bajo la foto: al elegir una vía se vuelve a la foto
    const stacked = window.matchMedia('(max-width: 1023.98px)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const canvas = root.querySelector('.topo-editor-canvas');
    let saving = false;

    function normalizeLine(line) {
        return {
            points: (line.points || []).map((p) => (p[2] ? [p[0], p[1], 1] : [p[0], p[1]])),
            markers: { start: line.markers?.start ?? null, end: line.markers?.end ?? null },
            label: line.label ?? null,
            branch_of: line.branch_of ?? null,
        };
    }

    // Estado editable: líneas (las sin puntos no cuentan: elegir una vía sin dibujar no es un cambio) + datos de vías
    function serializeLines() {
        return JSON.stringify([...lines.entries()].filter(([, line]) => line.points.length).sort((a, b) => a[0] - b[0]));
    }

    function serialize() {
        return JSON.stringify({ l: serializeLines(), d: [...drafts.entries()].sort((a, b) => a[0] - b[0]) });
    }

    // Una vía con sus datos editados encima (lo que se muestra mientras no se guarda)
    function climbView(id) {
        const climb = climbs.get(id);
        return climb ? { ...climb, ...drafts.get(id) } : null;
    }

    function isDirty() {
        return serialize() !== savedSnapshot;
    }

    // Guarda el estado actual en "deshacer" antes de un cambio
    function checkpoint() {
        undoStack.push(serialize());
        if (undoStack.length > 100) undoStack.shift();
        redoStack.length = 0;
    }

    function restore(snapshot) {
        const state = JSON.parse(snapshot);
        lines = new Map(JSON.parse(state.l));
        drafts = new Map(state.d);
        if (selected !== null && !climbs.has(selected)) selected = null;
        selectedPoint = null;
        render();
    }

    function undo() {
        if (!undoStack.length) return;
        redoStack.push(serialize());
        restore(undoStack.pop());
    }

    function redo() {
        if (!redoStack.length) return;
        undoStack.push(serialize());
        restore(redoStack.pop());
    }

    function lineOf(climbId) {
        if (!lines.has(climbId)) {
            lines.set(climbId, { points: [], markers: { start: null, end: null }, label: null, branch_of: null });
        }
        return lines.get(climbId);
    }

    // --- Coordenadas ---

    // Evento → px de la foto (coordenadas de usuario del SVG)
    function toImage(event) {
        const point = svg.createSVGPoint();
        point.x = event.clientX;
        point.y = event.clientY;
        const p = point.matrixTransform(svg.getScreenCTM().inverse());
        return [p.x, p.y];
    }

    const toNormalized = ([x, y]) => [round4(clamp(x / W, 0, 1)), round4(clamp(y / H, 0, 1))];
    const toPx = (p) => [p[0] * W, p[1] * H];

    // Cuántas unidades de la foto mide un px de pantalla (para el tamaño de los puntos y del "snap")
    function pxScale() {
        const rect = svg.getBoundingClientRect();
        return rect.width ? Math.max(view.w / rect.width, view.h / rect.height) : 1;
    }

    // Primer punto: se pega a la línea madre (variante) o, si está cerca, a un punto de otra línea
    function snapFirst(climbId, normalized) {
        const line = lines.get(climbId);
        const parent = line?.branch_of ? lines.get(line.branch_of) : null;
        const p = toPx(normalized);
        let best = null;
        const consider = (candidate) => {
            const d = Math.hypot(candidate[0] * W - p[0], candidate[1] * H - p[1]);
            if (!best || d < best.d) best = { point: candidate, d };
        };

        if (parent && parent.points.length) {
            parent.points.forEach(consider);
            return [best.point[0], best.point[1]];
        }

        lines.forEach((other, id) => id !== climbId && other.points.forEach(consider));
        return best && best.d <= SNAP_PX * pxScale() ? [best.point[0], best.point[1]] : normalized;
    }

    // --- Dibujo ---

    function el(name, attributes = {}, parent = null) {
        const node = document.createElementNS(SVG_NS, name);
        Object.entries(attributes).forEach(([key, value]) => node.setAttribute(key, value));
        if (parent) parent.appendChild(node);
        return node;
    }

    function render() {
        renderLines();
        renderHandles();
        renderSidebar();
        updateButtons();
    }

    function renderLines() {
        layers.lines.replaceChildren();
        layers.labels.replaceChildren();

        lines.forEach((line, climbId) => {
            const climb = climbs.get(climbId);
            if (!climb) return;
            const isSelected = climbId === selected;
            const geo = geometry(line.points, W, H, line.label);

            const group = el('g', {
                class: `topo-line is-${climb.band}${isSelected ? ' is-active' : ''}${selected !== null && !isSelected ? ' is-muted' : ''}`,
                'data-climb-id': climbId,
            }, layers.lines);

            // Un solo punto: se ve como punto suelto hasta que se marque el segundo
            if (!geo) {
                if (line.points.length === 1) {
                    const [x, y] = toPx(line.points[0]);
                    el('circle', { class: 'topo-marker is-filled', cx: x, cy: y, r: Math.max(W, H) / 200 }, group);
                }
                return;
            }

            el('path', { class: 'topo-hit', d: geo.full }, group);
            if (geo.visible) {
                el('path', { class: 'topo-casing', d: geo.visible }, group);
                el('path', { class: 'topo-stroke', d: geo.visible }, group);
            }
            if (geo.hidden) {
                el('path', { class: 'topo-casing is-hidden', d: geo.hidden }, group);
                el('path', { class: 'topo-stroke is-hidden', d: geo.hidden }, group);
            }
            renderMarkers(group, line, geo);

            const [lx, ly] = geo.label;
            const label = el('g', {
                class: `topo-label is-${climb.band}${isSelected ? ' is-active is-draggable' : ''}${selected !== null && !isSelected ? ' is-muted' : ''}`,
                'data-climb-id': climbId,
                'data-label': '',
            }, layers.labels);
            el('circle', { cx: lx, cy: ly, r: 1.3 * geo.unit }, label);
            const text = el('text', { x: lx, y: ly, 'font-size': (climb.line >= 100 ? 1.2 : 1.5) * geo.unit }, label);
            text.textContent = climb.line ?? '·';
        });
    }

    // Mismas marcas que partials/topo.blade.php
    function renderMarkers(group, line, geo) {
        const u = geo.unit;
        const [sx, sy] = geo.start;
        const [ex, ey] = geo.end;

        if (line.markers.start === 'foot') {
            el('circle', { class: 'topo-marker is-filled', cx: sx, cy: sy, r: 0.55 * u }, group);
        } else if (line.markers.start === 'sit') {
            const text = el('text', { class: 'topo-marker-text', x: sx - 1.6 * u, y: sy, 'font-size': 1.6 * u }, group);
            text.textContent = 'S';
        }

        if (line.markers.end === 'anchor') {
            [-0.75, 0.75].forEach((dx) => {
                const cx = ex + dx * u;
                const r = 0.6 * u;
                el('path', { class: 'topo-marker', d: `M${cx - r} ${ey - r}L${cx + r} ${ey + r}M${cx + r} ${ey - r}L${cx - r} ${ey + r}` }, group);
            });
        } else if (line.markers.end === 'top') {
            el('path', { class: 'topo-marker', d: `M${ex - 1.2 * u} ${ey}L${ex + 1.2 * u} ${ey}` }, group);
        }
    }

    function renderHandles() {
        layers.handles.replaceChildren();
        const line = selected !== null ? lines.get(selected) : null;
        if (!line) return;

        const scale = pxScale();
        const r = handlePx() * scale;
        const hit = (coarsePointer.matches ? HIT_PX_COARSE : HIT_PX_FINE) * scale;
        line.points.forEach((p, index) => {
            const [x, y] = toPx(p);
            // Área táctil invisible y más grande que el punto: con el dedo, un toque cerca agarra el punto
            el('circle', { class: 'topo-handle-hit', cx: x, cy: y, r: hit, 'data-point': index }, layers.handles);
            el('circle', {
                class: `topo-handle${index === selectedPoint ? ' is-selected' : ''}${index === 0 ? ' is-first' : ''}`,
                cx: x,
                cy: y,
                r: index === selectedPoint ? r * 1.25 : r,
                'data-point': index,
            }, layers.handles);
        });
    }

    const handlePx = () => (coarsePointer.matches ? HANDLE_PX_COARSE : HANDLE_PX_FINE);

    function renderSidebar() {
        // Lista de vías
        const sorted = [...climbs.keys()].map(climbView).sort((a, b) =>
            (a.line ?? Infinity) - (b.line ?? Infinity) || a.name.localeCompare(b.name, 'es'));
        ui.climbs.replaceChildren(...sorted.map((climb) => {
            const line = lines.get(climb.id);
            const drawn = line && line.points.length >= 2;
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `topo-climb${climb.id === selected ? ' is-selected' : ''}`;
            button.dataset.climbId = climb.id;
            button.setAttribute('aria-pressed', climb.id === selected ? 'true' : 'false');
            button.innerHTML = `
                <span class="climb-line-badge"></span>
                <span class="topo-climb-name"></span>
                <span class="topo-climb-grade grade-pill"></span>
                <span class="topo-climb-state material-symbols-rounded" aria-hidden="true"></span>`;
            const badge = button.querySelector('.climb-line-badge');
            badge.textContent = climb.line ?? '–';
            badge.classList.toggle('is-empty', climb.line == null);
            button.querySelector('.topo-climb-name').textContent = climb.name;
            const grade = button.querySelector('.topo-climb-grade');
            grade.textContent = climb.grade ?? 'Sin grado';
            grade.classList.add(`is-${climb.band ?? 'none'}`);
            const state = button.querySelector('.topo-climb-state');
            state.textContent = drawn ? 'check_circle' : 'edit';
            state.classList.toggle('is-done', drawn);
            button.setAttribute('aria-label', `${climb.line ? climb.line + '. ' : ''}${climb.name}, ${drawn ? 'con línea' : 'sin línea'}`);
            item.appendChild(button);
            return item;
        }));
        ui.climbsEmpty.hidden = climbs.size > 0;

        // Opciones de la línea seleccionada
        const climb = selected !== null ? climbView(selected) : null;
        ui.linePanel.hidden = !climb;
        if (!climb) {
            ui.hint.textContent = climbs.size
                ? `Elige ${noun.singular === 'vía' ? 'una vía' : 'un boulder'} en la lista o toca su línea en la foto.`
                : '';
            return;
        }

        const line = lines.get(selected) ?? { points: [], markers: { start: null, end: null }, label: null, branch_of: null };
        ui.lineTitle.textContent = `${climb.line ? climb.line + '. ' : ''}${climb.name}`;
        fillClimbFields(climb);
        ui.markerStart.value = line.markers.start ?? '';
        ui.markerEnd.value = line.markers.end ?? '';

        // Variante de: otras líneas con trazado que no nazcan (directa o indirectamente) de esta
        const options = [...lines.entries()]
            .filter(([id, other]) => id !== selected && other.points.length >= 2 && !descendsFrom(id, selected) && climbs.has(id))
            .map(([id]) => climbView(id));
        ui.branch.replaceChildren(new Option('Ninguna (línea propia)', ''), ...options.map((other) =>
            new Option(`${other.line ? other.line + '. ' : ''}${other.name}`, other.id)));
        ui.branch.value = line.branch_of ?? '';

        ui.hint.textContent = line.points.length === 0
            ? 'Toca la foto en el pie de la línea y sigue hacia arriba, punto por punto.'
            : line.points.length === 1
                ? 'Sigue tocando la foto para marcar el recorrido.'
                : 'Toca la foto para seguir la línea, arrastra un punto para moverlo o toca la línea para agregar uno en medio.';
    }

    function descendsFrom(climbId, ancestorId) {
        let current = lines.get(climbId)?.branch_of;
        const seen = new Set();
        while (current != null && !seen.has(current)) {
            if (current === ancestorId) return true;
            seen.add(current);
            current = lines.get(current)?.branch_of;
        }
        return false;
    }

    function updateButtons() {
        const line = selected !== null ? lines.get(selected) : null;
        const hasPoint = line && selectedPoint !== null && line.points[selectedPoint];
        ui.deletePoint.disabled = !hasPoint;
        ui.pointBar.hidden = !line || line.points.length === 0;
        if (line && line.points.length) {
            ui.pointStatus.textContent = hasPoint
                ? `Punto ${selectedPoint + 1} de ${line.points.length} · ${coarsePointer.matches
                    ? '«Tramo oculto»: el tramo que sigue pasa por detrás'
                    : 'flechas para moverlo, Supr para borrarlo'}`
                : (coarsePointer.matches ? 'Toca un punto para elegirlo.' : 'Haz clic en un punto para elegirlo.');
        }
        // El tramo oculto empieza en el punto: el último no tiene tramo
        ui.hidden.disabled = !hasPoint || selectedPoint >= line.points.length - 1;
        ui.hidden.setAttribute('aria-pressed', hasPoint && line.points[selectedPoint][2] ? 'true' : 'false');
        ui.resetLabel.disabled = !line || !line.label;
        ui.removeLine.disabled = !line || !line.points.length;
        ui.undo.disabled = !undoStack.length;
        ui.redo.disabled = !redoStack.length;
        ui.save.disabled = saving || !isDirty();
    }

    function setStatus(message, tone = '') {
        ui.status.textContent = message;
        ui.status.dataset.tone = tone;
    }

    // --- Acciones ---

    function select(climbId) {
        selected = climbId;
        selectedPoint = null;
        render();
    }

    function addPoint(normalized) {
        const line = lineOf(selected);
        checkpoint();
        const point = line.points.length === 0 ? snapFirst(selected, normalized) : normalized;
        line.points.push(point);
        selectedPoint = line.points.length - 1;
        render();
    }

    function insertPoint(normalized) {
        const line = lines.get(selected);
        const { index } = nearestSegment(line.points.map(toPx), toPx(normalized));
        checkpoint();
        // El punto nuevo hereda si el tramo era oculto
        const point = line.points[index][2] ? [...normalized, 1] : normalized;
        line.points.splice(index + 1, 0, point);
        selectedPoint = index + 1;
        render();
        return selectedPoint;
    }

    function deletePoint() {
        const line = lines.get(selected);
        if (!line || selectedPoint === null) return;
        checkpoint();
        line.points.splice(selectedPoint, 1);
        selectedPoint = line.points.length ? Math.min(selectedPoint, line.points.length - 1) : null;
        if (!line.points.length) clearLine(selected);
        render();
    }

    // Una línea sin puntos deja de existir; sus variantes pasan a ser líneas propias
    function clearLine(climbId) {
        lines.delete(climbId);
        lines.forEach((other) => {
            if (other.branch_of === climbId) other.branch_of = null;
        });
    }

    // --- Interacción con la foto (pointer events) ---

    const pointers = new Map();
    let gesture = null;

    svg.addEventListener('pointerdown', (event) => {
        // Botón izquierdo dibuja; el central (rueda) mueve la foto
        if (event.pointerType === 'mouse' && event.button !== 0 && event.button !== 1) return;
        if (event.button === 1) event.preventDefault(); // sin el autoscroll del navegador
        svg.setPointerCapture(event.pointerId);
        pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

        // Dos dedos: zoom y desplazamiento
        if (pointers.size === 2) {
            cancelLongPress();
            const [a, b] = [...pointers.values()];
            gesture = { type: 'pinch', distance: Math.hypot(a.x - b.x, a.y - b.y), view: { ...view }, center: midpoint(a, b) };
            return;
        }
        if (pointers.size > 2) return;

        const target = event.target;
        const start = { x: event.clientX, y: event.clientY, moved: false };

        // Mover la foto es explícito: barra espaciadora o botón central (con dos dedos, arriba). Un arrastre
        // "normal" sobre la foto nunca la desplaza: así no se mueve mientras se dibuja
        if (spaceHeld || event.button === 1) {
            gesture = { type: 'pan', start, view: { ...view } };
            canvas.classList.add('is-panning');
            return;
        }

        // Sobre el trazo, aunque caiga en el área táctil de un punto: agregar un punto en medio
        const touched = target.dataset.point !== undefined ? touchedPoint(event, Number(target.dataset.point)) : null;
        if (touched === 'segment') {
            const before = serialize();
            const index = insertPoint(toNormalized(toImage(event)));
            gesture = { type: 'point', start: { ...start, moved: true }, index, before, inserted: true };
            return;
        }

        // Punto de la línea seleccionada: arrastrar (y mantener pulsado en táctil = borrar)
        if (touched !== null) {
            selectedPoint = touched;
            gesture = { type: 'point', start, index: selectedPoint, before: serialize() };
            if (event.pointerType !== 'mouse') startLongPress();
            render();
            return;
        }

        // Número de la línea seleccionada: moverlo
        const label = target.closest('[data-label]');
        if (label && Number(label.dataset.climbId) === selected) {
            gesture = { type: 'label', start, before: serialize() };
            return;
        }

        const lineEl = target.closest('.topo-line');
        const climbId = lineEl ? Number(lineEl.dataset.climbId) : null;
        if (label && !lineEl) {
            gesture = { type: 'pick', start, climbId: Number(label.dataset.climbId) };
            return;
        }

        // Sobre la línea seleccionada: agregar un punto en medio y arrastrarlo
        if (climbId !== null && climbId === selected && target.classList.contains('topo-hit')) {
            const before = serialize();
            const index = insertPoint(toNormalized(toImage(event)));
            gesture = { type: 'point', start: { ...start, moved: true }, index, before, inserted: true };
            return;
        }

        // Otra línea: seleccionarla al soltar; fondo: si fue un toque (sin deslizar), agregar un punto
        gesture = climbId !== null && climbId !== selected
            ? { type: 'pick', start, climbId }
            : { type: 'tap', start, tolerance: TAP_TOLERANCE[event.pointerType] ?? TAP_TOLERANCE.mouse };
    });

    // Las áreas táctiles se solapan cuando los puntos están juntos: gana el punto visible bajo el dedo,
    // luego el trazo (agregar en medio) y, si no, el punto cuya área se tocó
    function touchedPoint(event, hitIndex) {
        const line = lines.get(selected);
        const scale = pxScale();
        const p = toImage(event);
        const pointsPx = line.points.map(toPx);
        let nearest = hitIndex;
        let nearestDistance = Infinity;
        pointsPx.forEach(([x, y], index) => {
            const d = Math.hypot(p[0] - x, p[1] - y);
            if (d < nearestDistance) [nearest, nearestDistance] = [index, d];
        });
        if (nearestDistance <= (coarsePointer.matches ? GRAB_PX_COARSE : handlePx() + 3) * scale) return nearest;
        if (pointsPx.length >= 2 && nearestSegment(pointsPx, p).distance <= INSERT_PX * scale) return 'segment';
        return hitIndex;
    }

    svg.addEventListener('pointermove', (event) => {
        if (!pointers.has(event.pointerId) || !gesture) return;
        pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

        if (gesture.type === 'pinch' && pointers.size === 2) {
            const [a, b] = [...pointers.values()];
            const distance = Math.hypot(a.x - b.x, a.y - b.y);
            const center = midpoint(a, b);
            zoomTo(gesture.view.w * gesture.distance / distance, gesture.center, gesture.view);
            const scale = pxScale();
            setView({ ...view, x: view.x - (center.x - gesture.center.x) * scale, y: view.y - (center.y - gesture.center.y) * scale });
            return;
        }

        const { start } = gesture;
        const distance = Math.hypot(event.clientX - start.x, event.clientY - start.y);
        if (gesture.type === 'tap') {
            if (distance > gesture.tolerance) start.moved = true; // se deslizó: no es un toque
            return;
        }
        if (!start.moved && distance < DRAG_THRESHOLD) return;
        start.moved = true;
        cancelLongPress();

        if (gesture.type === 'point') {
            const line = lines.get(selected);
            let point = toNormalized(toImage(event));
            if (gesture.index === 0) point = snapFirst(selected, point);
            const hidden = line.points[gesture.index][2];
            line.points[gesture.index] = hidden ? [...point, 1] : point;
            renderLines();
            renderHandles();
        } else if (gesture.type === 'label') {
            lines.get(selected).label = toNormalized(toImage(event));
            renderLines();
        } else if (gesture.type === 'pan') {
            const scale = pxScale();
            setView({
                ...gesture.view,
                x: gesture.view.x - (event.clientX - start.x) * scale,
                y: gesture.view.y - (event.clientY - start.y) * scale,
            });
        }
    });

    function endPointer(event) {
        if (!pointers.has(event.pointerId)) return;
        pointers.delete(event.pointerId);
        cancelLongPress();
        if (!gesture) return;

        if (gesture.type === 'pinch') {
            if (pointers.size === 0) gesture = null;
            return;
        }

        const { type, start } = gesture;
        if ((type === 'point' || type === 'label') && start.moved) {
            // Un arrastre es un solo paso de "deshacer" (con el estado de antes de empezar)
            if (!gesture.inserted) {
                undoStack.push(gesture.before);
                redoStack.length = 0;
            }
            render();
        } else if (type === 'pick' && !start.moved) {
            select(gesture.climbId);
        } else if (type === 'pan') {
            canvas.classList.remove('is-panning');
        } else if (type === 'tap' && !start.moved && event.type === 'pointerup') {
            if (selected === null) {
                ui.hint.textContent = `Primero elige ${noun.singular === 'vía' ? 'una vía' : 'un boulder'} en la lista.`;
            } else {
                addPoint(toNormalized(toImage(event)));
            }
        } else {
            render();
        }
        gesture = null;
    }

    svg.addEventListener('pointerup', endPointer);
    svg.addEventListener('pointercancel', endPointer);

    let longPressTimer = null;
    function startLongPress() {
        cancelLongPress();
        longPressTimer = setTimeout(() => {
            gesture = null;
            deletePoint();
            navigator.vibrate?.(30);
        }, LONG_PRESS_MS);
    }
    function cancelLongPress() {
        clearTimeout(longPressTimer);
        longPressTimer = null;
    }

    // --- Zoom ---

    const midpoint = (a, b) => ({ x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 });

    function setView(next) {
        // Que la foto no se pierda de vista: el centro siempre dentro de la imagen
        // La foto nunca se sale del recuadro: sin zoom no se mueve; con zoom, solo dentro de la imagen
        next.x = clamp(next.x, 0, W - next.w);
        next.y = clamp(next.y, 0, H - next.h);
        view = next;
        svg.setAttribute('viewBox', `${view.x} ${view.y} ${view.w} ${view.h}`);
        renderHandles();
    }

    // Zoom manteniendo fijo el punto de pantalla "center" (por defecto, el centro del lienzo)
    function zoomTo(width, center = null, from = view) {
        const w = clamp(width, W / MAX_ZOOM, W);
        const h = w * H / W;
        const rect = svg.getBoundingClientRect();
        const cx = center ? (center.x - rect.left) / rect.width : 0.5;
        const cy = center ? (center.y - rect.top) / rect.height : 0.5;
        setView({ x: from.x + (from.w - w) * cx, y: from.y + (from.h - h) * cy, w, h });
    }

    // Rueda sola = bajar por la página (no secuestra el scroll). Ctrl/⌘ + rueda o pellizco del trackpad = zoom
    svg.addEventListener('wheel', (event) => {
        if (!event.ctrlKey && !event.metaKey) {
            if (!wheelHintShown) {
                wheelHintShown = true;
                ui.hint.textContent = 'Para acercar con la rueda, mantén Ctrl (⌘ en Mac). También puedes usar los botones de zoom.';
            }
            return;
        }
        event.preventDefault();
        zoomTo(view.w * (event.deltaY > 0 ? 1.15 : 1 / 1.15), { x: event.clientX, y: event.clientY });
    }, { passive: false });
    let wheelHintShown = false;

    // Barra espaciadora mantenida = mano para mover la foto con el mouse (como en editores de imagen)
    let spaceHeld = false;
    listen(document, 'keydown', (event) => {
        if (event.code !== 'Space' || event.target.closest('input, select, textarea, button, a, [contenteditable]')) return;
        event.preventDefault(); // sin bajar la página
        if (!spaceHeld) {
            spaceHeld = true;
            canvas.classList.add('can-pan');
        }
    });
    listen(document, 'keyup', (event) => {
        if (event.code !== 'Space') return;
        spaceHeld = false;
        canvas.classList.remove('can-pan');
    });
    listen(window, 'blur', () => {
        spaceHeld = false;
        canvas.classList.remove('can-pan', 'is-panning');
    });

    root.querySelectorAll('[data-editor-zoom]').forEach((button) => button.addEventListener('click', () => {
        const action = button.dataset.editorZoom;
        if (action === 'fit') setView({ x: 0, y: 0, w: W, h: H });
        else {
            zoomTo(view.w * (action === 'in' ? 1 / 1.5 : 1.5));
            centerOnSelected();
        }
        if (view.w < W) {
            ui.hint.textContent = coarsePointer.matches
                ? 'Con zoom, muévete por la foto arrastrando con dos dedos.'
                : 'Con zoom, muévete por la foto manteniendo la barra espaciadora y arrastrando (o con el botón central del mouse).';
        }
    }));

    // Con botones no hay un punto de pantalla que fijar: se acerca al punto o a la línea en edición, no al centro de la foto
    function centerOnSelected() {
        const points = selected !== null ? lines.get(selected)?.points : null;
        if (!points?.length) return;
        if (selectedPoint !== null && points[selectedPoint]) {
            const [px, py] = toPx(points[selectedPoint]);
            setView({ ...view, x: px - view.w / 2, y: py - view.h / 2 });
            return;
        }
        const xs = points.map((p) => p[0] * W);
        const ys = points.map((p) => p[1] * H);
        const cx = (Math.min(...xs) + Math.max(...xs)) / 2;
        const cy = (Math.min(...ys) + Math.max(...ys)) / 2;
        setView({ ...view, x: cx - view.w / 2, y: cy - view.h / 2 });
    }

    listen(window, 'resize', renderHandles);

    // --- Panel lateral ---

    ui.climbs.addEventListener('click', (event) => {
        const button = event.target.closest('[data-climb-id]');
        if (!button) return;
        select(Number(button.dataset.climbId));
        bringCanvasIntoView();
    });

    // Al elegir una vía, la foto completa a la vista: en una columna la lista queda bajo ella; en dos, el pie fijo
    // (guardar) tapa su borde inferior hasta que la foto se fija arriba al bajar
    function bringCanvasIntoView() {
        const rect = canvas.getBoundingClientRect();
        const footer = root.querySelector('.topo-editor-footer').getBoundingClientRect();
        if (rect.top >= 0 && rect.bottom <= footer.top) return;
        const target = stacked.matches ? canvas : canvas.closest('.topo-editor-stage');
        target.scrollIntoView({ block: 'start', behavior: reducedMotion.matches ? 'auto' : 'smooth' });
    }

    [ui.markerStart, ui.markerEnd].forEach((field) => field.addEventListener('change', () => {
        checkpoint();
        lineOf(selected).markers[field.dataset.editorMarker] = field.value || null;
        render();
    }));

    ui.branch.addEventListener('change', () => {
        checkpoint();
        const line = lineOf(selected);
        line.branch_of = ui.branch.value ? Number(ui.branch.value) : null;
        if (line.branch_of && line.points.length) line.points[0] = snapFirst(selected, line.points[0]);
        render();
    });

    ui.hidden.addEventListener('click', () => {
        const line = lines.get(selected);
        if (!line || selectedPoint === null) return;
        checkpoint();
        const [x, y, hidden] = line.points[selectedPoint];
        line.points[selectedPoint] = hidden ? [x, y] : [x, y, 1];
        render();
    });

    ui.deletePoint.addEventListener('click', deletePoint);

    ui.resetLabel.addEventListener('click', () => {
        checkpoint();
        lineOf(selected).label = null;
        render();
    });

    ui.removeLine.addEventListener('click', () => {
        if (!lines.has(selected)) return;
        checkpoint();
        clearLine(selected);
        selectedPoint = null;
        render();
        setStatus('Línea quitada. Puedes deshacerlo antes de guardar.');
    });

    ui.undo.addEventListener('click', undo);
    ui.redo.addEventListener('click', redo);

    // --- Teclado ---

    listen(document, 'keydown', (event) => {
        const typing = event.target.closest('input, select, textarea, [contenteditable]');
        const mod = event.ctrlKey || event.metaKey;

        if (mod && event.key.toLowerCase() === 'z' && !typing) {
            event.preventDefault();
            event.shiftKey ? redo() : undo();
            return;
        }
        if (mod && event.key.toLowerCase() === 'y' && !typing) {
            event.preventDefault();
            redo();
            return;
        }
        if (mod && event.key.toLowerCase() === 's') {
            event.preventDefault();
            save();
            return;
        }
        if (typing || selected === null) return;

        const line = lines.get(selected);
        if ((event.key === 'Delete' || event.key === 'Backspace') && selectedPoint !== null) {
            event.preventDefault();
            deletePoint();
        } else if (event.key === 'Escape') {
            selectedPoint = null;
            render();
        } else if (line && selectedPoint !== null && event.key.startsWith('Arrow')) {
            // Mover el punto con flechas (1 px de pantalla; con Mayús, 10)
            event.preventDefault();
            const step = pxScale() * (event.shiftKey ? 10 : 1);
            const [x, y, hidden] = line.points[selectedPoint];
            const delta = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] }[event.key];
            checkpoint();
            const moved = toNormalized([x * W + delta[0], y * H + delta[1]]);
            line.points[selectedPoint] = hidden ? [...moved, 1] : moved;
            render();
        } else if (line && line.points.length && (event.key === '[' || event.key === ']')) {
            // [ y ] recorren los puntos de la línea seleccionada
            const last = line.points.length - 1;
            selectedPoint = selectedPoint === null
                ? (event.key === ']' ? 0 : last)
                : clamp(selectedPoint + (event.key === ']' ? 1 : -1), 0, last);
            render();
        }
    });

    // --- Datos de la vía seleccionada (nombre, N°, grado) ---

    const climbKeys = ['name', 'line', 'grade_id'];

    function fillClimbFields(climb) {
        ui.climbFields.forEach((field) => {
            if (document.activeElement === field) return; // no mover el cursor mientras se escribe
            const value = climb[field.dataset.editorClimbField];
            if (field.tagName === 'SELECT' && value != null && !field.querySelector(`option[value="${value}"]`)) {
                // Grado retirado que la vía ya tenía: se agrega para no perderlo al guardar
                field.append(new Option(`${climb.grade ?? 'Grado actual'} (retirado)`, value));
            }
            field.value = value ?? '';
        });
    }

    function readClimbField(field) {
        const raw = field.value.trim();
        if (field.dataset.editorClimbField === 'name') return raw;
        return raw === '' ? null : Number(raw);
    }

    // Un cambio = un paso de deshacer: se guarda el estado al entrar al campo y se registra al cambiar
    let beforeFieldEdit = null;
    ui.climbFields.forEach((field) => {
        field.addEventListener('focus', () => { beforeFieldEdit = serialize(); });
        field.addEventListener('input', () => {
            if (selected === null) return;
            const original = climbs.get(selected);
            const draft = { ...(drafts.get(selected) ?? {}), [field.dataset.editorClimbField]: readClimbField(field) };
            // Si volvió a los valores guardados, deja de ser un cambio
            const same = climbKeys.every((key) => (key in draft ? draft[key] : original[key] ?? null) === (original[key] ?? null));
            if (same) drafts.delete(selected); else drafts.set(selected, draft);
            renderSidebar();
            updateButtons();
        });
        field.addEventListener('change', () => {
            if (beforeFieldEdit && beforeFieldEdit !== serialize()) {
                undoStack.push(beforeFieldEdit);
                redoStack.length = 0;
                updateButtons();
            }
            beforeFieldEdit = serialize();
        });
    });

    // --- Alta rápida de una vía ---

    if (ui.newClimb) {
        const toggleQuick = (open) => {
            ui.quickForm.hidden = !open;
            ui.newClimb.setAttribute('aria-expanded', open ? 'true' : 'false');
            ui.quickError.hidden = true;
            if (open) ui.quickForm.querySelector('[name="name"]').focus();
        };
        ui.newClimb.addEventListener('click', () => toggleQuick(ui.quickForm.hidden));
        ui.quickCancel.addEventListener('click', () => toggleQuick(false));
        if (data.openNew) requestAnimationFrame(() => toggleQuick(true));

        ui.quickForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = new FormData(ui.quickForm);
            const submit = ui.quickForm.querySelector('[type="submit"]');
            submit.disabled = true;
            try {
                const response = await request('POST', urls.quickClimb, {
                    climb: {
                        line: form.get('line') || null,
                        name: form.get('name'),
                        grade_id: form.get('grade_id') || null,
                    },
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok) {
                    ui.quickErrorText.textContent = firstError(body) ?? 'No se pudo agregar. Inténtalo de nuevo.';
                    ui.quickError.hidden = false;
                    return;
                }
                climbs.set(body.id, body);
                ui.quickForm.reset();
                toggleQuick(false);
                select(body.id);
                bringCanvasIntoView();
                window.showToast?.(`${noun.singular === 'vía' ? 'Vía agregada' : 'Boulder agregado'}: ahora dibuja su línea.`);
            } catch (error) {
                ui.quickErrorText.textContent = 'Sin conexión. Inténtalo de nuevo.';
                ui.quickError.hidden = false;
            } finally {
                submit.disabled = false;
            }
        });
    }

    // --- Guardar ---

    async function save() {
        if (saving || !isDirty()) return;

        const incomplete = [...lines.entries()].filter(([, line]) => line.points.length === 1);
        if (incomplete.length) {
            const climb = climbs.get(incomplete[0][0]);
            setStatus(`La línea de ${climb?.name ?? 'una vía'} tiene un solo punto: agrega otro o quítala.`, 'error');
            select(incomplete[0][0]);
            return;
        }

        const payload = [...lines.entries()]
            .filter(([, line]) => line.points.length >= 2)
            .map(([climbId, line]) => ({
                climb_id: climbId,
                points: line.points,
                markers: line.markers,
                label: line.label,
                branch_of: line.branch_of && lines.get(line.branch_of)?.points.length >= 2 ? line.branch_of : null,
            }));

        // Nombre vacío: se avisa antes de mandar nada
        const unnamed = [...drafts.entries()].find(([, draft]) => 'name' in draft && !draft.name);
        if (unnamed) {
            setStatus(`${noun.singular === 'vía' ? 'La vía' : 'El boulder'} necesita un nombre.`, 'error');
            select(unnamed[0]);
            return;
        }

        saving = true;
        updateButtons();
        setStatus('Guardando…');
        try {
            // 1) Datos de las vías editadas (cada una queda con su registro en el historial)
            for (const id of [...drafts.keys()]) {
                const climb = climbView(id);
                const response = await request('PUT', urls.updateClimb.replace('__ID__', id), {
                    climb: { name: climb.name, line: climb.line, grade_id: climb.grade_id },
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok) {
                    select(id);
                    setStatus(`${climb.name || 'Sin nombre'}: ${firstError(body) ?? body.message ?? 'no se pudo guardar.'}`, 'error');
                    return;
                }
                climbs.set(id, body);
                drafts.delete(id);
            }

            // 2) Líneas, solo si cambiaron
            if (serializeLines() !== JSON.parse(savedSnapshot).l) {
                const response = await request('PUT', urls.sync, { version, lines: payload });
                const body = await response.json().catch(() => ({}));
                if (!response.ok) {
                    setStatus(response.status === 429
                        ? 'Hiciste muchos cambios seguidos. Espera un rato y vuelve a guardar.'
                        : (firstError(body) ?? body.message ?? 'No se pudo guardar. Inténtalo de nuevo.'), 'error');
                    return;
                }
                version = body.version;
            }

            savedSnapshot = serialize();
            render();
            setStatus('Cambios guardados.', 'success');
            window.showToast?.('Cambios guardados.');
        } catch (error) {
            setStatus('Sin conexión: tus cambios siguen aquí, vuelve a guardar cuando tengas señal.', 'error');
        } finally {
            saving = false;
            updateButtons();
        }
    }

    ui.save.addEventListener('click', save);

    // Navegar con Turbo no dispara beforeunload
    listen(window, 'beforeunload', (event) => {
        if (isDirty()) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    listen(document, 'turbo:before-visit', (event) => {
        if (isDirty() && !window.confirm('Tienes cambios sin guardar en el topo. ¿Salir igual y perderlos?')) {
            event.preventDefault();
        }
    });

    // --- Inicio ---
    root.hidden = false;
    render();
    if (selected !== null) {
        root.querySelector(`.topo-climb[data-climb-id="${selected}"]`)?.scrollIntoView({ block: 'nearest' });
    }
}

// --- Utilidades ---

function request(method, url, body) {
    return fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });
}

function firstError(body) {
    const errors = body?.errors ? Object.values(body.errors) : [];
    return errors.length ? errors[0][0] : null;
}

function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
}

function round4(value) {
    return Math.round(value * 10000) / 10000;
}
