<?php

namespace App\Support;

/**
 * Geometría de una línea del topo: de los puntos normalizados (0–1) a los trazados SVG en px de la foto.
 * La curva pasa por todos los puntos (Catmull-Rom uniforme → Bézier cúbicas), así quien dibuja controla el
 * recorrido con pocos clics. El mismo algoritmo está en resources/js/topo/geometry.js (editor): si cambia
 * uno, cambia el otro (tests/Unit/TopoPathTest.php fija los casos).
 */
final class TopoPath
{
    /**
     * @param  array<int, array{0: float, 1: float, 2?: int|bool}>  $points  [x, y, oculto?] normalizados
     * @param  array{0: float, 1: float}|null  $label  posición del número (normalizada); null = automática
     * @return array{full: string, visible: string, hidden: string, start: array{0: float, 1: float}, end: array{0: float, 1: float}, label: array{0: float, 1: float}, unit: float}|null
     */
    public static function geometry(array $points, int $width, int $height, ?array $label = null): ?array
    {
        $px = array_values(array_map(fn ($p) => [
            (float) $p[0] * $width,
            (float) $p[1] * $height,
            ! empty($p[2]),
        ], $points));

        $n = count($px);
        if ($n < 2) {
            return null;
        }

        // Unidad de tamaño de las marcas: 1 % del lado mayor de la foto
        $unit = max($width, $height) / 100;

        $full = 'M'.self::pt($px[0]);
        $runs = ['visible' => '', 'hidden' => ''];
        $current = null;

        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $px[max($i - 1, 0)];
            $p1 = $px[$i];
            $p2 = $px[$i + 1];
            $p3 = $px[min($i + 2, $n - 1)];

            $c1 = [$p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6];
            $c2 = [$p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6];
            $segment = 'C'.self::pt($c1).' '.self::pt($c2).' '.self::pt($p2);

            $full .= $segment;

            // El tramo es oculto si lo marca el punto donde empieza; cada cambio abre un subtrazado
            $kind = $p1[2] ? 'hidden' : 'visible';
            if ($kind !== $current) {
                $runs[$kind] .= 'M'.self::pt($p1);
                $current = $kind;
            }
            $runs[$kind] .= $segment;
        }

        $start = [$px[0][0], $px[0][1]];
        $end = [$px[$n - 1][0], $px[$n - 1][1]];

        // Número: donde lo dejaron o, por defecto, bajo el inicio de la línea (sin salirse de la foto)
        $labelPoint = $label !== null
            ? [(float) $label[0] * $width, (float) $label[1] * $height]
            : [$start[0], $start[1] + 2.2 * $unit];
        // Margen para que el número (radio 1.3 unidades, ×2.2 en teléfonos: --topo-mark-scale) no se corte en el borde
        $margin = 3 * $unit;
        $labelPoint = [
            self::clamp($labelPoint[0], $margin, $width - $margin),
            self::clamp($labelPoint[1], $margin, $height - $margin),
        ];

        return [
            'full' => $full,
            'visible' => $runs['visible'],
            'hidden' => $runs['hidden'],
            'start' => self::round($start),
            'end' => self::round($end),
            'label' => self::round($labelPoint),
            'unit' => round($unit, 2),
        ];
    }

    private static function pt(array $p): string
    {
        return self::num($p[0]).' '.self::num($p[1]);
    }

    // Un decimal, sin ".0" ni "-0"
    private static function num(float $value): string
    {
        $rounded = round($value, 1);

        return (string) ($rounded == 0 ? 0 : $rounded);
    }

    private static function round(array $p): array
    {
        return [round($p[0], 1), round($p[1], 1)];
    }

    private static function clamp(float $value, float $min, float $max): float
    {
        return max($min, min($max, $value));
    }
}
