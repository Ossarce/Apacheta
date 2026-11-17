<?php

use App\Support\HtmlSanitizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sanea el HTML guardado antes de que existieran los mutators con HtmlSanitizer (Spot, Zone, Entry).
 * Se muestra con {!! !!}, así que una fila vieja con <script> u on* seguiría ejecutándose. De paso cambia los
 * espacios duros de Quill por espacios normales (con ellos el texto se cortaba a mitad de palabra).
 * Con DB::table y no con los modelos: no genera registros de actividad ni toca updated_at.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'spots' => 'description',
        'zones' => 'details',
        'entries' => 'description',
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $column) {
            DB::table($table)->whereNotNull($column)->orderBy('id')->select(['id', $column])
                ->chunkById(200, function ($rows) use ($table, $column) {
                    foreach ($rows as $row) {
                        $clean = HtmlSanitizer::clean($row->{$column});
                        if ($clean !== $row->{$column}) {
                            DB::table($table)->where('id', $row->id)->update([$column => $clean]);
                        }
                    }
                });
        }
    }

    // Sin vuelta atrás: no se guarda el HTML inseguro original
    public function down(): void {}
};
