<?php

use Database\Seeders\GradeSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Grados en un solo catálogo: boulder_grades y route_grades pasan a grades, agrupados en grade_systems
 * (V-scale, Fontainebleau, YDS, Francés…) con una dificultad común por disciplina para ordenar y convertir.
 *
 * - Copia los grados existentes y re-mapea grade_id en boulders, vías y el historial (activity_log).
 * - El grado "¿?" desaparece: grade_id pasa a ser nullable y NULL es "sin grado".
 * - Papelera (soft deletes) en grados, sistemas y tipos de escalada: retirar = deja de ser asignable,
 *   pero lo que ya lo usa lo sigue mostrando.
 * - activity_log.visibility: "public" (historial de la comunidad) o "admin" (cambios de catálogos).
 * - Sistema preferido de cada usuario para ver los grados convertidos.
 */
return new class extends Migration
{
    // disciplina => [tabla vieja, columna vieja, sistema nuevo, tabla de escaladas, alias en activity_log]
    private const LEGACY = [
        'boulder' => ['boulder_grades', 'boulder_grade', 'V-scale', 'boulders', 'boulder'],
        'route' => ['route_grades', 'route_grade', 'YDS', 'climbing_routes', 'route'],
    ];

    public function up(): void
    {
        Schema::create('grade_systems', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            // boulder | route
            $table->string('discipline', 10)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_system_id')->constrained('grade_systems')->restrictOnDelete();
            $table->string('name', 20);
            // Escala común de la disciplina (ver GradeSeeder): ordena, filtra por rango y convierte
            $table->unsignedSmallInteger('difficulty')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['grade_system_id', 'name']);
        });

        $now = now();

        foreach (self::LEGACY as $discipline => [$oldTable, $oldColumn, $systemName, $climbTable, $alias]) {
            $systemId = DB::table('grade_systems')->insertGetId([
                'name' => $systemName,
                'discipline' => $discipline,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // id viejo => id nuevo (null para "¿?" y similares)
            $map = [];
            $lastDifficulty = 0;
            foreach (DB::table($oldTable)->orderBy('id')->get() as $row) {
                $name = trim((string) $row->{$oldColumn});
                if ($name === '' || str_contains($name, '?')) {
                    $map[$row->id] = null;
                    continue;
                }
                // Grados que no están en el catálogo base: justo después del anterior (los ids seguían la dificultad)
                $difficulty = GradeSeeder::difficultyFor($systemName, $name) ?? $lastDifficulty + 1;
                $lastDifficulty = $difficulty;

                $map[$row->id] = DB::table('grades')->where('grade_system_id', $systemId)->where('name', $name)->value('id')
                    ?? DB::table('grades')->insertGetId([
                        'grade_system_id' => $systemId,
                        'name' => $name,
                        'difficulty' => $difficulty,
                        'created_at' => $row->created_at ?? $now,
                        'updated_at' => $row->updated_at ?? $now,
                    ]);
            }

            Schema::table($climbTable, function (Blueprint $table) {
                $table->dropForeign(['grade_id']);
            });
            Schema::table($climbTable, function (Blueprint $table) {
                $table->unsignedBigInteger('grade_id')->nullable()->change();
            });

            // Se leen todas las filas antes de escribir: así un id nuevo nunca se confunde con uno viejo
            $climbs = DB::table($climbTable)->whereNotNull('grade_id')->pluck('grade_id', 'id');
            foreach ($climbs as $climbId => $oldGradeId) {
                DB::table($climbTable)->where('id', $climbId)->update(['grade_id' => $map[$oldGradeId] ?? null]);
            }

            Schema::table($climbTable, function (Blueprint $table) {
                $table->foreign('grade_id')->references('id')->on('grades')->restrictOnDelete();
            });

            $this->remapActivity($alias, $map);
        }

        (new GradeSeeder())->run();

        Schema::drop('boulder_grades');
        Schema::drop('route_grades');

        Schema::table('climbing_types', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('activity_log', function (Blueprint $table) {
            $table->string('visibility', 10)->default('public')->index();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('route_grade_system_id')->nullable()->constrained('grade_systems')->nullOnDelete();
            $table->foreignId('boulder_grade_system_id')->nullable()->constrained('grade_systems')->nullOnDelete();
        });
    }

    /**
     * Vuelve a las dos tablas viejas (best-effort): cada disciplina recupera todos sus grados ordenados
     * por dificultad, con "¿?" como id 1 para lo que quedó sin grado.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('route_grade_system_id');
            $table->dropConstrainedForeignId('boulder_grade_system_id');
        });

        Schema::table('activity_log', function (Blueprint $table) {
            $table->dropIndex(['visibility']);
            $table->dropColumn('visibility');
        });

        Schema::table('climbing_types', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        $now = now();

        foreach (self::LEGACY as $discipline => [$oldTable, $oldColumn, $systemName, $climbTable, $alias]) {
            Schema::create($oldTable, function (Blueprint $table) use ($oldColumn) {
                $table->id();
                $table->string($oldColumn);
                $table->timestamps();
            });

            $unknownId = DB::table($oldTable)->insertGetId([$oldColumn => '¿?', 'created_at' => $now, 'updated_at' => $now]);

            // id nuevo => id viejo; NULL (sin grado) => "¿?"
            $map = [];
            $grades = DB::table('grades')
                ->join('grade_systems', 'grade_systems.id', '=', 'grades.grade_system_id')
                ->where('grade_systems.discipline', $discipline)
                ->orderBy('grades.difficulty')->orderBy('grades.id')
                ->get(['grades.id', 'grades.name']);
            foreach ($grades as $grade) {
                $map[$grade->id] = DB::table($oldTable)->insertGetId([$oldColumn => $grade->name, 'created_at' => $now, 'updated_at' => $now]);
            }

            Schema::table($climbTable, function (Blueprint $table) {
                $table->dropForeign(['grade_id']);
            });

            $climbs = DB::table($climbTable)->pluck('grade_id', 'id');
            foreach ($climbs as $climbId => $gradeId) {
                DB::table($climbTable)->where('id', $climbId)->update(['grade_id' => $map[$gradeId] ?? $unknownId]);
            }

            Schema::table($climbTable, function (Blueprint $table) use ($oldTable) {
                $table->unsignedBigInteger('grade_id')->nullable(false)->change();
                $table->foreign('grade_id')->references('id')->on($oldTable);
            });

            $this->remapActivity($alias, $map);
        }

        Schema::drop('grades');
        Schema::drop('grade_systems');
    }

    /**
     * Re-mapea grade_id dentro de activity_log.changes: {grade_id: [antes, después]} en created/updated
     * y {grade_id: valor} en la foto de deleted.
     */
    private function remapActivity(string $alias, array $map): void
    {
        $rows = DB::table('activity_log')->where('subject_type', $alias)->whereNotNull('changes')->get(['id', 'changes']);

        foreach ($rows as $row) {
            $changes = json_decode($row->changes, true);
            if (! is_array($changes) || ! array_key_exists('grade_id', $changes)) {
                continue;
            }

            $remap = fn ($id) => $id === null || $id === '' ? $id : ($map[$id] ?? null);
            $changes['grade_id'] = is_array($changes['grade_id'])
                ? array_map($remap, $changes['grade_id'])
                : $remap($changes['grade_id']);

            DB::table('activity_log')->where('id', $row->id)->update(['changes' => json_encode($changes)]);
        }
    }
};
