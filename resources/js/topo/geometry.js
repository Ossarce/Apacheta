// Geometría de una línea del topo: misma lógica que App\Support\TopoPath (PHP). Si cambia una, cambia la otra
// (tests/Unit/TopoPathTest.php tiene los casos fijos). Puntos normalizados [x, y, oculto?] → trazados en px.

// Un decimal, redondeando como PHP (mitad lejos del cero), sin "-0"
function num(value) {
    const rounded = Math.sign(value) * Math.round(Math.abs(value) * 10) / 10;
    return String(rounded === 0 ? 0 : rounded);
}

const pt = (p) => `${num(p[0])} ${num(p[1])}`;
const round1 = (p) => [Math.sign(p[0]) * Math.round(Math.abs(p[0]) * 10) / 10, Math.sign(p[1]) * Math.round(Math.abs(p[1]) * 10) / 10];
const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

/**
 * @param {Array<[number, number, (number|boolean)?]>} points normalizados 0–1
 * @param {[number, number]|null} label posición del número (normalizada) o null = automática
 * @returns {{full: string, visible: string, hidden: string, start: number[], end: number[], label: number[], unit: number}|null}
 */
export function geometry(points, width, height, label = null) {
    const px = points.map((p) => [p[0] * width, p[1] * height, Boolean(p[2])]);
    const n = px.length;
    if (n < 2) return null;

    const unit = Math.max(width, height) / 100;

    let full = 'M' + pt(px[0]);
    const runs = { visible: '', hidden: '' };
    let current = null;

    for (let i = 0; i < n - 1; i++) {
        const p0 = px[Math.max(i - 1, 0)];
        const p1 = px[i];
        const p2 = px[i + 1];
        const p3 = px[Math.min(i + 2, n - 1)];

        const c1 = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6];
        const c2 = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6];
        const segment = 'C' + pt(c1) + ' ' + pt(c2) + ' ' + pt(p2);

        full += segment;

        const kind = p1[2] ? 'hidden' : 'visible';
        if (kind !== current) {
            runs[kind] += 'M' + pt(p1);
            current = kind;
        }
        runs[kind] += segment;
    }

    const start = [px[0][0], px[0][1]];
    const end = [px[n - 1][0], px[n - 1][1]];

    let labelPoint = label
        ? [label[0] * width, label[1] * height]
        : [start[0], start[1] + 2.2 * unit];
    // Igual que TopoPath: cabe el número agrandado en teléfonos (--topo-mark-scale)
    const margin = 3 * unit;
    labelPoint = [clamp(labelPoint[0], margin, width - margin), clamp(labelPoint[1], margin, height - margin)];

    return {
        full,
        visible: runs.visible,
        hidden: runs.hidden,
        start: round1(start),
        end: round1(end),
        label: round1(labelPoint),
        unit: Math.round(unit * 100) / 100,
    };
}

// Índice del tramo (entre puntos i e i+1) más cercano a p, midiendo sobre la poligonal (px)
export function nearestSegment(pointsPx, p) {
    let best = { index: 0, distance: Infinity };
    for (let i = 0; i < pointsPx.length - 1; i++) {
        const d = distanceToSegment(p, pointsPx[i], pointsPx[i + 1]);
        if (d < best.distance) best = { index: i, distance: d };
    }
    return best;
}

function distanceToSegment(p, a, b) {
    const dx = b[0] - a[0];
    const dy = b[1] - a[1];
    const lengthSq = dx * dx + dy * dy;
    const t = lengthSq ? clamp(((p[0] - a[0]) * dx + (p[1] - a[1]) * dy) / lengthSq, 0, 1) : 0;
    return Math.hypot(p[0] - (a[0] + t * dx), p[1] - (a[1] + t * dy));
}
