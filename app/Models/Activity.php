<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registro de actividad (trait Concerns\Auditable).
 * changes: {campo: [antes, después]} en created/updated; foto {campo: valor} en deleted.
 * visibility: "public" (sectores, zonas, vías/boulders: historial de la comunidad) o
 * "admin" (catálogos: grados, sistemas de graduación, tipos de escalada; solo el panel).
 */
class Activity extends Model
{
    protected $table = 'activity_log';

    const UPDATED_AT = null;

    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_ADMIN = 'admin';

    protected $fillable = ['user_id', 'subject_type', 'subject_id', 'spot_id', 'event', 'changes', 'visibility'];

    protected $casts = [
        'changes' => 'array',
    ];

    // Nombre legible de cada campo auditado
    public const FIELD_LABELS = [
        'name' => 'Nombre',
        'climbing_type_id' => 'Tipo de escalada',
        'image' => 'Foto',
        'description' => 'Descripción',
        'details' => 'Detalles',
        'bus' => 'Acceso en transporte público',
        'car' => 'Acceso en auto',
        'bike' => 'Acceso en bicicleta',
        'region' => 'Región',
        'latitude' => 'Latitud',
        'longitude' => 'Longitud',
        'line' => 'N° de línea',
        'grade_id' => 'Grado',
        'grade_system_id' => 'Sistema de graduación',
        'difficulty' => 'Dificultad',
        'discipline' => 'Disciplina',
        'setter_id' => 'Abridor',
        'spot_id' => 'Sector',
        'zone_id' => 'Zona',
        'user_id' => 'Creado por',
        // Topo (fotos y líneas)
        'caption' => 'Descripción de la foto',
        'image_sm' => 'Foto (versión liviana)',
        'image_thumb' => 'Foto (miniatura)',
        'position' => 'Orden',
        'width' => 'Ancho',
        'height' => 'Alto',
        'topo_id' => 'Foto',
        'climbable_type' => 'Tipo',
        'climbable_id' => 'Vía',
        'points' => 'Trazado',
        'markers' => 'Marcas',
        'label' => 'Posición del número',
        'branch_of_id' => 'Variante de',
    ];

    // Campos largos (HTML de Quill) o técnicos: en el historial no se muestra el valor
    public const OPAQUE_FIELDS = ['description', 'details', 'image', 'latitude', 'longitude', 'user_id', 'spot_id', 'zone_id',
        'image_sm', 'image_thumb', 'width', 'height', 'topo_id', 'climbable_type', 'climbable_id', 'points', 'markers', 'label', 'branch_of_id'];

    public const SUBJECT_LABELS = [
        'spot' => 'el sector',
        'zone' => 'la zona',
        'route' => 'la vía',
        'boulder' => 'el boulder',
        'grade' => 'el grado',
        'grade_system' => 'el sistema de graduación',
        'climbing_type' => 'el tipo de escalada',
        'topo' => 'la foto del topo',
        'topo_line' => 'la línea de',
    ];

    private static ?string $eventOverride = null;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subject()
    {
        return $this->morphTo()->withTrashed();
    }

    public function spot()
    {
        return $this->belongsTo(Spot::class)->withTrashed();
    }

    // Lo que ve la comunidad (historial, aportes del perfil); los cambios de catálogos quedan para el panel
    public function scopePublic(Builder $query): void
    {
        $query->where('visibility', self::VISIBILITY_PUBLIC);
    }

    public function isAdminOnly(): bool
    {
        return $this->visibility === self::VISIBILITY_ADMIN;
    }

    /**
     * Durante $callback, los registros que genere Auditable usan $event (p. ej. "reverted").
     */
    public static function withEvent(string $event, callable $callback): mixed
    {
        static::$eventOverride = $event;
        try {
            return $callback();
        } finally {
            static::$eventOverride = null;
        }
    }

    public static function overrideEvent(string $event): string
    {
        return static::$eventOverride ?? $event;
    }

    /**
     * Los cambios registrados. Ojo: dentro del modelo $this->changes es la propiedad interna de
     * Eloquent (cambios del último save), no esta columna; por eso siempre se lee con getAttribute().
     */
    public function changeSet(): array
    {
        return $this->getAttribute('changes') ?? [];
    }

    public function fieldLabel(string $field): string
    {
        return self::FIELD_LABELS[$field] ?? Str::headline($field);
    }

    public function isOpaque(string $field): bool
    {
        return in_array($field, self::OPAQUE_FIELDS, true);
    }

    // "el sector Petorca", "la vía Foothook"
    public function subjectDescription(): string
    {
        $name = $this->subject?->name
            ?? ($this->changeSet()['name'][1] ?? $this->changeSet()['name'] ?? null)
            ?? '#' . $this->subject_id;

        return (self::SUBJECT_LABELS[$this->subject_type] ?? 'el elemento') . ' ' . $name;
    }

    public function verb(): string
    {
        return match ($this->event) {
            'created' => 'creó',
            'updated' => 'editó',
            // Los catálogos (grados, tipos…) no van a la papelera de moderación: se retiran
            'deleted' => $this->isAdminOnly() ? 'retiró' : 'envió a la papelera',
            'restored' => 'restauró',
            'reverted' => 'revirtió un cambio de',
            default => $this->event,
        };
    }

    /**
     * Valor legible para el historial: nombre del grado/tipo en vez del id, "Sí/No" en accesos.
     * Los campos opacos (HTML, fotos, coordenadas) se muestran como "modificado".
     */
    public function displayValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($field) {
            'bus', 'car', 'bike' => $value ? 'Sí' : 'No',
            'climbing_type_id' => ClimbingType::withTrashed()->find($value)?->name ?? "#{$value}",
            'grade_id' => Grade::withTrashed()->with('system')->find($value)?->fullName() ?? "#{$value}",
            'grade_system_id' => GradeSystem::withTrashed()->find($value)?->name ?? "#{$value}",
            'discipline' => GradeSystem::DISCIPLINES[$value] ?? (string) $value,
            default => (string) $value,
        };
    }

    // Zonas y fotos de topo ya buscadas para subjectUrl (null = no existe o está en la papelera). Viven en un servicio
    // "scoped" (AppServiceProvider): se reinician en cada petición, job o test, así no se filtran datos entre ellos.
    private static function subjectCache(): object
    {
        return app('activity.subject-cache');
    }

    /**
     * Precarga las zonas y fotos de topo que necesita subjectUrl() en una lista del historial: dos consultas en vez
     * de una por fila. Las vistas siguen llamando a subjectUrl() igual. Requiere la relación subject cargada.
     *
     * @param  iterable<Activity>  $activities
     */
    public static function preloadSubjectUrls(iterable $activities): void
    {
        $activities = collect($activities instanceof \Illuminate\Pagination\AbstractPaginator ? $activities->items() : $activities);

        // El nombre de una línea del topo ("la línea de {vía}") lee su vía
        (new \Illuminate\Database\Eloquent\Collection($activities->all()))
            ->loadMorph('subject', [TopoLine::class => ['climbable']]);

        $topoIds = $activities->where('subject_type', 'topo_line')->map(fn ($a) => $a->subject?->topo_id)
            ->filter()->unique()->diff(array_keys(self::subjectCache()->topos));
        if ($topoIds->isNotEmpty()) {
            $topos = Topo::whereIn('id', $topoIds)->get(['id', 'zone_id'])->keyBy('id');
            $cache = self::subjectCache();
            foreach ($topoIds as $id) {
                $cache->topos[$id] = $topos->get($id);
            }
        }

        $zoneIds = $activities->whereIn('subject_type', ['route', 'boulder', 'topo'])->map(fn ($a) => $a->subject?->zone_id)
            ->merge(collect(self::subjectCache()->topos)->filter()->pluck('zone_id'))
            ->filter()->unique()->diff(array_keys(self::subjectCache()->zones));
        if ($zoneIds->isNotEmpty()) {
            $zones = Zone::whereIn('id', $zoneIds)->get(['id', 'spot_id'])->keyBy('id');
            $cache = self::subjectCache();
            foreach ($zoneIds as $id) {
                $cache->zones[$id] = $zones->get($id);
            }
        }
    }

    private static function cachedZone(?int $id): ?Zone
    {
        if (! $id) {
            return null;
        }

        $cache = self::subjectCache();

        return array_key_exists($id, $cache->zones) ? $cache->zones[$id] : ($cache->zones[$id] = Zone::find($id));
    }

    private static function cachedTopo(?int $id): ?Topo
    {
        if (! $id) {
            return null;
        }

        $cache = self::subjectCache();

        return array_key_exists($id, $cache->topos) ? $cache->topos[$id] : ($cache->topos[$id] = Topo::find($id));
    }

    // Enlace a la página pública del elemento (null si está en la papelera o ya no existe)
    public function subjectUrl(): ?string
    {
        $subject = $this->subject;
        if (! $subject || $subject->trashed()) {
            return null;
        }

        return match ($this->subject_type) {
            'spot' => route('public.spot', $subject->id),
            'zone' => route('public.zone', ['spot' => $subject->spot_id, 'zone' => $subject->id]),
            'route', 'boulder' => ($zone = self::cachedZone($subject->zone_id))
                ? route('public.zone', ['spot' => $zone->spot_id, 'zone' => $zone->id])
                : null,
            'topo' => ($zone = self::cachedZone($subject->zone_id))
                ? route('public.zone', ['spot' => $zone->spot_id, 'zone' => $zone->id]) . '#topo-' . $subject->id
                : null,
            'topo_line' => ($topo = self::cachedTopo($subject->topo_id)) && ($zone = self::cachedZone($topo->zone_id))
                ? route('public.zone', ['spot' => $zone->spot_id, 'zone' => $zone->id]) . '#topo-' . $topo->id
                : null,
            'grade' => route('admin.grades.index', ['q' => $subject->name]),
            'grade_system' => route('admin.grade-systems.index', ['q' => $subject->name]),
            'climbing_type' => route('admin.climbing-types.index', ['q' => $subject->name]),
            default => null,
        };
    }

    // Se puede revertir una edición (si queda algún campo sin editar después), restaurar algo de la papelera
    // o deshacer una reversión (de la actividad pública: los catálogos se restauran desde su página del panel)
    public function isRevertible(): bool
    {
        if ($this->isAdminOnly() || $this->subject === null) {
            return false;
        }

        if ($this->isFieldEdit()) {
            return (bool) $this->revertPlan()['fields'];
        }

        return match ($this->event) {
            'deleted' => $this->subject->trashed(),
            // Deshacer una restauración: devolverlo a la papelera
            'reverted' => ! $this->subject->trashed(),
            default => false,
        };
    }

    // Edición de campos ({campo: [antes, después]}): un "updated" o la reversión de una edición
    public function isFieldEdit(): bool
    {
        return in_array($this->event, ['updated', 'reverted'], true) && $this->changeSet();
    }

    // Una reversión sin cambios fue restaurar algo de la papelera (las de una edición guardan [antes, después])
    public function isRestoreRevert(): bool
    {
        return $this->event === 'reverted' && ! $this->changeSet();
    }

    private ?array $revertPlan = null;

    /**
     * Qué campos de esta edición se pueden devolver a su valor "antes": solo los que siguen con el valor que dejó
     * esta edición. Los que alguien cambió después quedan como conflicto y no se tocan (no se pisan ediciones
     * más nuevas), con el registro del último cambio para explicar por qué.
     *
     * @return array{fields: array<string, array{current: mixed, to: mixed}>, conflicts: array<string, array{current: mixed, by: ?Activity}>}
     */
    public function revertPlan(): array
    {
        if ($this->revertPlan !== null) {
            return $this->revertPlan;
        }

        $plan = ['fields' => [], 'conflicts' => []];
        $subject = $this->subject;
        if (! $subject || ! $this->isFieldEdit()) {
            return $this->revertPlan = $plan;
        }

        foreach ($this->changeSet() as $field => [$old, $new]) {
            $current = $subject->getRawOriginal($field);
            if (self::sameValue($current, $new)) {
                $plan['fields'][$field] = ['current' => $current, 'to' => $old];
            } else {
                $plan['conflicts'][$field] = ['current' => $current, 'by' => $this->laterChangeOf($field)];
            }
        }

        return $this->revertPlan = $plan;
    }

    // El último cambio posterior a este que tocó $field en el mismo elemento
    private function laterChangeOf(string $field): ?Activity
    {
        return Activity::where('subject_type', $this->subject_type)
            ->where('subject_id', $this->subject_id)
            ->where('id', '>', $this->id)
            ->whereNotNull('changes')
            ->with('user')
            ->latest('id')
            ->get()
            ->first(fn ($activity) => array_key_exists($field, $activity->changeSet()));
    }

    // Mismo valor para efectos del historial: vacío = null, booleanos como 0/1, números por valor ("-33.10" = -33.1)
    private static function sameValue(mixed $a, mixed $b): bool
    {
        $normalize = fn ($value) => match (true) {
            $value === null, $value === '' => null,
            is_bool($value) => (int) $value,
            default => $value,
        };
        [$a, $b] = [$normalize($a), $normalize($b)];

        if (is_numeric($a) && is_numeric($b)) {
            return abs((float) $a - (float) $b) < 1e-9;
        }

        return (string) $a === (string) $b && ($a === null) === ($b === null);
    }

    /**
     * Revierte una edición (devuelve a "antes" los campos del plan; con $only, solo esos), restaura un elemento
     * de la papelera o deshace una reversión (una reversión de edición guarda [antes, después], así que revertirla
     * reaplica el cambio). Lo resultante queda registrado como "reverted" (salvo deshacer una restauración: "deleted").
     *
     * @param  array<int, string>|null  $only
     * @return array{reverted: array<int, string>, skipped: array<int, string>} campos revertidos y saltados (conflictos)
     */
    public function revert(?array $only = null): array
    {
        return DB::transaction(function () use ($only) {
            // Deshacer una restauración = devolverlo a la papelera. Se registra como "deleted" normal (con su foto),
            // así se puede volver a restaurar desde el historial o la papelera.
            if ($this->isRestoreRevert()) {
                $this->subject->delete();
                Report::closeFor($this, 'Reversión deshecha');

                return ['reverted' => [], 'skipped' => []];
            }

            if ($this->event === 'deleted') {
                Activity::withEvent('reverted', fn () => $this->subject->restore());
                Report::closeFor($this, 'Restaurado');

                return ['reverted' => [], 'skipped' => []];
            }

            $plan = $this->revertPlan();
            $fields = array_keys($plan['fields']);
            if ($only !== null) {
                $fields = array_values(array_intersect($fields, $only));
            }

            if ($fields) {
                Activity::withEvent('reverted', function () use ($plan, $fields) {
                    $subject = $this->subject;
                    foreach ($fields as $field) {
                        $value = $plan['fields'][$field]['to'];
                        // Los campos JSON (trazado del topo) se registran como el string crudo: sin decodificar
                        // se volverían a codificar al guardar ("[[0.1,…]]" → "\"[[0.1,…]]\"")
                        if (is_string($value) && $subject->hasCast($field, ['array', 'json', 'object', 'collection'])) {
                            $value = json_decode($value, true);
                        }
                        $subject->{$field} = $value;
                    }
                    $subject->save();
                });

                // Si alguien había reportado este cambio, queda atendido
                Report::closeFor($this, 'Cambio revertido');
            }
            $this->revertPlan = null;

            return ['reverted' => $fields, 'skipped' => array_keys($plan['conflicts'])];
        });
    }

    /**
     * Revierte en bloque los aportes de $user (vandalismo): sus ediciones, de la más nueva a la más vieja, para que
     * cada una encuentre los valores que dejó la anterior. Los campos que otra persona cambió después se respetan.
     * Con $trashCreated también envía a la papelera lo que creó. Filtros: un sector y/o desde una fecha.
     *
     * @return array{edits: int, fields: int, skipped: int, trashed: int}
     */
    public static function revertUserChanges(User $user, ?int $spotId = null, ?\DateTimeInterface $since = null, bool $trashCreated = false): array
    {
        $summary = ['edits' => 0, 'fields' => 0, 'skipped' => 0, 'trashed' => 0];

        $activities = Activity::public()
            ->where('user_id', $user->id)
            ->whereIn('event', $trashCreated ? ['updated', 'created'] : ['updated'])
            ->when($spotId, fn ($q) => $q->where('spot_id', $spotId))
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->latest('id')
            ->get();

        DB::transaction(function () use ($activities, &$summary) {
            foreach ($activities as $activity) {
                if ($activity->event === 'created') {
                    if ($activity->subject && ! $activity->subject->trashed()) {
                        $activity->subject->delete();
                        $summary['trashed']++;
                    }
                    continue;
                }

                if (! $activity->subject) {
                    continue;
                }
                $result = $activity->revert();
                $summary['edits'] += $result['reverted'] ? 1 : 0;
                $summary['fields'] += count($result['reverted']);
                $summary['skipped'] += count($result['skipped']);
            }
        });

        return $summary;
    }
}
