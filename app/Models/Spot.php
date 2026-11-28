<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Spot extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = ['user_id', 'name','climbing_type_id' , 'image', 'bus', 'car', 'bike', 'description', 'region', 'latitude', 'longitude'];

    // Sin casts, 0 (de la base) y false (del formulario) contaban como cambio y aparecían en el historial
    protected $casts = [
        'bus' => 'boolean',
        'car' => 'boolean',
        'bike' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    // Los comentarios son polimórficos (sin FK): se borran solo al eliminar definitivamente
    // (no al mandar a la papelera, para poder restaurar). Las respuestas caen por la FK parent_id.
    protected static function booted(): void
    {
        static::forceDeleting(fn($model) => $model->comments()->withTrashed()->forceDelete());
    }

    public function auditSpotId(): ?int
    {
        return $this->id;
    }

    // La descripción la escribe la comunidad y se muestra con {!! !!}: se sanea al guardar
    protected function description(): Attribute
    {
        return Attribute::set(fn ($value) => HtmlSanitizer::clean($value));
    }

    public function countRoutes()
    {
        return $this->climbingType->name === 'Deportiva'
            ? $this->zones->sum(fn($zone) => $zone->climbing_routes_count ?? $zone->climbingRoutes->count())
            : 0;
    }

    public function countBoulders()
    {
        return $this->climbingType->name === 'Boulder'
            ? $this->zones->sum(fn($zone) => $zone->boulders_count ?? $zone->boulders->count())
            : 0;
    }

    // Resumen de líneas para cards y popups del mapa ("12 vías en 3 zonas"). Cuenta vías y boulders
    // sea cual sea el tipo: un sector Mixto o Tradicional también los tiene. Usa los withCount de las zonas.
    public function linesSummary(): string
    {
        $routes = $this->zones->sum(fn($zone) => $zone->climbing_routes_count ?? $zone->climbingRoutes->count());
        $boulders = $this->zones->sum(fn($zone) => $zone->boulders_count ?? $zone->boulders->count());
        $zones = $this->zones->count();

        $lines = array_filter([
            $routes ? $routes . ' ' . ($routes === 1 ? 'vía' : 'vías') : null,
            $boulders ? $boulders . ' ' . ($boulders === 1 ? 'boulder' : 'boulders') : null,
        ]);

        if (! $lines) {
            return 'Sin líneas cargadas aún';
        }

        return implode(' y ', $lines) . ' en ' . $zones . ' ' . ($zones === 1 ? 'zona' : 'zonas');
    }

    // Región sin el país (viene de la geocodificación: "Región de Valparaíso, Chile")
    public function shortRegion(): ?string
    {
        return trim(Str::before((string) $this->region, ',')) ?: null;
    }

    /**
     * Último movimiento visible de cada sector para las cards: el último cambio público del historial
     * (activity_log), o el alta si el sector es anterior al historial. Una consulta para toda la página.
     *
     * @return array<int, array{verb: string, at: \Illuminate\Support\Carbon, user: ?User}>
     */
    public static function lastEditsFor(iterable $spots): array
    {
        $spots = collect($spots instanceof \Illuminate\Contracts\Pagination\Paginator ? $spots->items() : $spots);
        if ($spots->isEmpty()) {
            return [];
        }

        $latest = Activity::public()
            ->whereIn('id', Activity::public()->whereIn('spot_id', $spots->pluck('id'))
                ->selectRaw('max(id)')->groupBy('spot_id'))
            ->with('user')
            ->get()
            ->keyBy('spot_id');

        $result = [];
        foreach ($spots as $spot) {
            $activity = $latest->get($spot->id);
            $result[$spot->id] = $activity
                ? ['verb' => $activity->event === 'created' ? 'Agregado' : 'Actualizado', 'at' => $activity->created_at, 'user' => $activity->user]
                : ['verb' => 'Agregado', 'at' => $spot->created_at, 'user' => $spot->user];
        }

        return $result;
    }

    /**
     * Rango de grados de cada sector para las cards ("6a–7b"), en el sistema preferido de $user (si eligió
     * uno) o en el del grado más fácil. Dos consultas para toda la página (vías y boulders), no una por card.
     * Devuelve [spot_id => ['route' => '6a–7b', 'boulder' => 'V2–V5']], una etiqueta por disciplina con líneas
     * graduadas (la clave permite rotular "Vías"/"Boulders" en el detalle). No se guarda en el
     * modelo (un atributo lo dejaría "sucio" y un save() lo registraría como edición en el historial).
     *
     * @return array<int, array<string, string>>
     */
    public static function gradeRangesFor(iterable $spots, ?User $user): array
    {
        // /spots pasa un paginador: collect() lo convertiría en su array (current_page, data…), no en los sectores
        $spots = collect($spots instanceof \Illuminate\Contracts\Pagination\Paginator ? $spots->items() : $spots);
        if ($spots->isEmpty()) {
            return [];
        }

        $ids = $spots->pluck('id');
        $gradeIdsBySpot = [];
        foreach (['climbing_routes', 'boulders'] as $table) {
            $rows = DB::table($table)
                ->join('zones', 'zones.id', '=', "{$table}.zone_id")
                ->whereIn('zones.spot_id', $ids)
                ->whereNull('zones.deleted_at')
                ->whereNull("{$table}.deleted_at")
                ->whereNotNull("{$table}.grade_id")
                ->distinct()
                ->get(['zones.spot_id', "{$table}.grade_id"]);
            foreach ($rows as $row) {
                $gradeIdsBySpot[$row->spot_id][] = $row->grade_id;
            }
        }

        $grades = Grade::with('system')->whereIn('id', collect($gradeIdsBySpot)->flatten()->unique())->get()->keyBy('id');

        $result = [];
        foreach ($spots as $spot) {
            $result[$spot->id] = collect($gradeIdsBySpot[$spot->id] ?? [])
                ->map(fn ($id) => $grades->get($id))
                ->filter()
                ->groupBy(fn (Grade $grade) => $grade->discipline())
                ->sortKeysDesc() // vías ("route") antes que boulders
                ->map(function ($disciplineGrades, $discipline) use ($user) {
                    $easiest = $disciplineGrades->sortBy('difficulty')->first();
                    $hardest = $disciplineGrades->sortByDesc('difficulty')->first();
                    // Mismo sistema en ambos extremos: el preferido o, si no hay, el del más fácil
                    $system = $user?->preferredGradeSystem($discipline) ?? $easiest->system;
                    $from = $easiest->equivalentIn($system)?->name ?? $easiest->name;
                    $to = $hardest->equivalentIn($system)?->name ?? $hardest->name;

                    return $from === $to ? $from : "{$from}–{$to}";
                })
                ->all();
        }

        return $result;
    }

    // Sector de boulder → sus zonas tienen boulders; cualquier otro tipo (Deportiva, Mixta, Tradicional) → vías
    public function isBoulder(): bool
    {
        return $this->climbingType?->name === 'Boulder';
    }

    /** @return class-string<ClimbingRoute|Boulder> */
    public function climbClass(): string
    {
        return $this->isBoulder() ? Boulder::class : ClimbingRoute::class;
    }

    // *** Relationships ***
    public function user() {
        return $this->belongsTo(User::class);
    }

    // Con withTrashed: un tipo retirado se sigue mostrando en los sectores que ya lo tienen
    public function climbingType() {
        return $this->belongsTo(ClimbingType::class)->withTrashed();
    }

    public function zones() {
        return $this->hasMany(Zone::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function comments() {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
