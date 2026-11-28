<?php

use App\Support\TopoPath;

// Casos fijos: resources/js/topo/geometry.js debe dar exactamente lo mismo (mismo algoritmo)

test('menos de dos puntos no es una línea', function () {
    expect(TopoPath::geometry([], 1000, 500))->toBeNull()
        ->and(TopoPath::geometry([[0.5, 0.5]], 1000, 500))->toBeNull();
});

test('dos puntos: una curva recta en px de la foto', function () {
    $geo = TopoPath::geometry([[0.1, 0.9], [0.1, 0.1]], 1000, 500);

    expect($geo['full'])->toBe('M100 450C100 383.3 100 116.7 100 50')
        ->and($geo['visible'])->toBe('M100 450C100 383.3 100 116.7 100 50')
        ->and($geo['hidden'])->toBe('')
        ->and($geo['start'])->toBe([100.0, 450.0])
        ->and($geo['end'])->toBe([100.0, 50.0])
        ->and($geo['unit'])->toBe(10.0);
});

test('la curva pasa por los puntos intermedios (Catmull-Rom)', function () {
    $geo = TopoPath::geometry([[0, 1], [0.5, 0.5], [1, 0]], 100, 100);

    expect($geo['full'])->toBe('M0 100C8.3 91.7 33.3 66.7 50 50C66.7 33.3 91.7 8.3 100 0');
});

test('un tramo oculto va en su propio trazado', function () {
    $geo = TopoPath::geometry([[0, 1], [0, 0.5, 1], [0, 0]], 100, 100);

    expect($geo['visible'])->toBe('M0 100C0 91.7 0 66.7 0 50')
        ->and($geo['hidden'])->toBe('M0 50C0 33.3 0 8.3 0 0');
});

test('el número va bajo el inicio por defecto, o donde lo dejaron, sin salirse de la foto', function () {
    // 2.2 unidades bajo el inicio (unidad = 1 % del lado mayor)
    expect(TopoPath::geometry([[0.5, 0.5], [0.5, 0.1]], 1000, 1000)['label'])->toBe([500.0, 522.0]);

    // Inicio en el borde inferior: se ajusta al margen (3 unidades, para el número agrandado en teléfonos)
    expect(TopoPath::geometry([[0.5, 1], [0.5, 0.1]], 1000, 1000)['label'])->toBe([500.0, 970.0]);

    expect(TopoPath::geometry([[0.5, 0.5], [0.5, 0.1]], 1000, 1000, [0.3, 0.4])['label'])->toBe([300.0, 400.0]);
});
