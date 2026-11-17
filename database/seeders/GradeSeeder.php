<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sistemas de graduación base y sus grados con la dificultad común de su disciplina.
 * Grados equivalentes de distintos sistemas comparten (o rondan) la misma dificultad: así se ordena,
 * se filtra por rango y se convierte (Grade::equivalentIn). Las escalas van en pasos de 10 para poder
 * insertar grados intermedios sin renumerar.
 *
 * Idempotente: solo agrega sistemas/grados que falten (no pisa lo que el admin haya editado).
 * Lo llama la migración unify_grades y DatabaseSeeder.
 */
class GradeSeeder extends Seeder
{
    public const CATALOG = [
        'V-scale' => [
            'discipline' => 'boulder',
            'grades' => [
                'VB' => 10, 'V0' => 20, 'V1' => 30, 'V2' => 40, 'V3' => 50, 'V4' => 60, 'V5' => 70,
                'V6' => 80, 'V7' => 90, 'V8' => 100, 'V9' => 110, 'V10' => 120, 'V11' => 130, 'V12' => 140,
                'V13' => 150, 'V14' => 160, 'V15' => 170, 'V16' => 180, 'V17' => 190,
            ],
        ],
        'Fontainebleau' => [
            'discipline' => 'boulder',
            'grades' => [
                '3' => 10, '4' => 20, '4+' => 25, '5' => 30, '5+' => 40, '6A' => 50, '6A+' => 55,
                '6B' => 60, '6B+' => 65, '6C' => 70, '6C+' => 75, '7A' => 80, '7A+' => 90, '7B' => 100,
                '7B+' => 105, '7C' => 110, '7C+' => 120, '8A' => 130, '8A+' => 140, '8B' => 150,
                '8B+' => 160, '8C' => 170, '8C+' => 180, '9A' => 190,
            ],
        ],
        'YDS' => [
            'discipline' => 'route',
            'grades' => [
                '5.0' => 10, '5.1' => 20, '5.2' => 30, '5.3' => 40, '5.4' => 50, '5.5' => 60, '5.6' => 70,
                '5.7' => 80, '5.8' => 90, '5.9' => 100,
                '5.10a' => 110, '5.10b' => 120, '5.10c' => 130, '5.10d' => 140,
                '5.11a' => 150, '5.11b' => 160, '5.11c' => 170, '5.11d' => 180,
                '5.12a' => 190, '5.12b' => 200, '5.12c' => 210, '5.12d' => 220,
                '5.13a' => 230, '5.13b' => 240, '5.13c' => 250, '5.13d' => 260,
                '5.14a' => 270, '5.14b' => 280, '5.14c' => 290, '5.14d' => 300,
                '5.15a' => 310, '5.15b' => 320, '5.15c' => 330, '5.15d' => 340,
            ],
        ],
        'Francés' => [
            'discipline' => 'route',
            'grades' => [
                '3' => 40, '4a' => 50, '4b' => 60, '4c' => 70, '5a' => 80, '5b' => 90, '5c' => 100,
                '6a' => 110, '6a+' => 120, '6b' => 130, '6b+' => 140, '6c' => 150, '6c+' => 165,
                '7a' => 180, '7a+' => 190, '7b' => 200, '7b+' => 210, '7c' => 220, '7c+' => 230,
                '8a' => 240, '8a+' => 250, '8b' => 260, '8b+' => 270, '8c' => 280, '8c+' => 290,
                '9a' => 300, '9a+' => 310, '9b' => 320, '9b+' => 330, '9c' => 340,
            ],
        ],
    ];

    public function run(): void
    {
        $now = now();

        foreach (self::CATALOG as $systemName => $system) {
            $systemId = DB::table('grade_systems')->where('name', $systemName)->value('id')
                ?? DB::table('grade_systems')->insertGetId([
                    'name' => $systemName,
                    'discipline' => $system['discipline'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            // Sin distinguir mayúsculas: el índice único de MySQL (collation _ci) trata "v3" y "V3" como el mismo
            // grado, así que un grado viejo cargado en minúsculas haría fallar el insert del catálogo
            $existing = DB::table('grades')->where('grade_system_id', $systemId)->pluck('name')
                ->map(fn ($name) => mb_strtolower($name))->all();

            $missing = collect($system['grades'])
                ->reject(fn ($difficulty, $name) => in_array(mb_strtolower((string) $name), $existing, true))
                ->map(fn ($difficulty, $name) => [
                    'grade_system_id' => $systemId,
                    'name' => (string) $name,
                    'difficulty' => $difficulty,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->values()
                ->all();

            if ($missing) {
                DB::table('grades')->insert($missing);
            }
        }
    }

    /** Dificultad de un grado del catálogo base, o null si no está. */
    public static function difficultyFor(string $system, string $grade): ?int
    {
        return self::CATALOG[$system]['grades'][$grade] ?? null;
    }
}
