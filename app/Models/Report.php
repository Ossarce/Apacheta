<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Reporte de un usuario sobre contenido de la comunidad (sector, zona, vía, boulder, comentario,
 * entrada del blog o un cambio del historial). Moderadores y superusuarios lo atienden en
 * /moderacion: los reportes del mismo contenido se ven agrupados y se cierran juntos.
 * Si el contenido se envía a la papelera (por cualquier vía) sus reportes pendientes se cierran solos.
 */
class Report extends Model
{
    protected $fillable = ['user_id', 'reportable_type', 'reportable_id', 'reason', 'details', 'status', 'resolution_note', 'resolved_by', 'resolved_at'];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    // Con "Otro" los detalles son obligatorios
    public const REASONS = [
        'Información incorrecta',
        'Ubicación incorrecta',
        'Duplicado',
        'Ya no existe o está cerrado',
        'Vandalismo',
        'Contenido inapropiado',
        'Otro',
    ];

    public const REASON_OTHER = 'Otro';

    public const STATUSES = [
        'pendiente' => 'Pendientes',
        'resuelto' => 'Resueltos',
        'descartado' => 'Descartados',
    ];

    public const SUBJECT_LABELS = [
        'spot' => 'Sector',
        'zone' => 'Zona',
        'route' => 'Vía',
        'boulder' => 'Boulder',
        'comment' => 'Comentario',
        'entry' => 'Entrada del blog',
        'activity' => 'Cambio del historial',
    ];

    // Contenido que un moderador puede enviar a la papelera desde la bandeja
    public const TRASHABLE = ['spot', 'zone', 'route', 'boulder', 'comment'];

    public function reportable()
    {
        // withTrashed se ignora en los tipos sin papelera (entrada, cambio del historial)
        return $this->morphTo()->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pendiente');
    }

    public function scopeFor($query, string $type, int $id)
    {
        return $query->where('reportable_type', $type)->where('reportable_id', $id);
    }

    public function isPending(): bool
    {
        return $this->status === 'pendiente';
    }

    /**
     * Cierra como resueltos los reportes pendientes de $subject (contenido enviado a la papelera,
     * cambio revertido...). Lo llaman Auditable, Comment y Activity::revert().
     */
    public static function closeFor(Model $subject, string $note, string $status = 'resuelto'): int
    {
        return static::pending()
            ->for($subject->getMorphClass(), $subject->getKey())
            ->update([
                'status' => $status,
                'resolution_note' => $note,
                'resolved_by' => Auth::id(),
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * Claves "tipo:id" con reporte pendiente del usuario actual. Una sola consulta por request:
     * los botones de reportar la usan para mostrarse como "Reportado".
     */
    public static function pendingKeysForCurrentUser(): array
    {
        $userId = Auth::id();
        if (! $userId) {
            return [];
        }

        return static::remember("report.keys.{$userId}", fn () => static::pending()
            ->where('user_id', $userId)
            ->get(['reportable_type', 'reportable_id'])
            ->map(fn ($report) => "{$report->reportable_type}:{$report->reportable_id}")
            ->flip()
            ->all());
    }

    // Contenidos distintos con reportes pendientes (badge del menú y del panel)
    public static function pendingSubjectsCount(): int
    {
        return static::remember('report.pending-subjects', fn () => DB::query()
            ->fromSub(static::pending()->select('reportable_type', 'reportable_id')->groupBy('reportable_type', 'reportable_id'), 'subjects')
            ->count());
    }

    // Caché por request (los atributos del request mueren con él; en tests cada llamada es un request nuevo)
    private static function remember(string $key, callable $callback): mixed
    {
        $attributes = request()->attributes;
        if (! $attributes->has($key)) {
            $attributes->set($key, $callback());
        }

        return $attributes->get($key);
    }

    public static function subjectLabelFor(string $type): string
    {
        return self::SUBJECT_LABELS[$type] ?? 'Elemento';
    }

    public function subjectLabel(): string
    {
        return self::subjectLabelFor($this->reportable_type);
    }

    // Nombre legible del contenido reportado (extracto si es un comentario)
    public function subjectName(): string
    {
        $subject = $this->reportable;

        if (! $subject) {
            return 'Contenido eliminado';
        }

        return match ($this->reportable_type) {
            'comment' => '«' . str($subject->comment)->limit(60) . '»',
            'entry' => $subject->title,
            'activity' => ucfirst($subject->verb()) . ' ' . $subject->subjectDescription(),
            default => $subject->name ?? "#{$this->reportable_id}",
        };
    }

    // ¿El contenido sigue publicado? (no está en la papelera ni se borró)
    public function subjectIsLive(): bool
    {
        $subject = $this->reportable;

        return $subject && ! (method_exists($subject, 'trashed') && $subject->trashed());
    }

    // Enlace a la página pública del contenido (null si está en la papelera o ya no existe)
    public function subjectUrl(): ?string
    {
        if (! $this->subjectIsLive()) {
            return null;
        }

        $subject = $this->reportable;

        return match ($this->reportable_type) {
            'spot' => route('public.spot', $subject->id),
            'zone' => route('public.zone', ['spot' => $subject->spot_id, 'zone' => $subject->id]),
            'route', 'boulder' => ($zone = Zone::find($subject->zone_id))
                ? route('public.zone', ['spot' => $zone->spot_id, 'zone' => $zone->id])
                : null,
            'comment' => $subject->publicUrl(),
            'entry' => route('public.entry', $subject->id),
            'activity' => $subject->spot_id ? route('spots.history', $subject->spot_id) : route('activity.index'),
            default => null,
        };
    }

    // Formulario de edición comunitaria del contenido (null si no se edita desde el sitio)
    public function subjectEditUrl(): ?string
    {
        if (! $this->subjectIsLive()) {
            return null;
        }

        $subject = $this->reportable;

        return match ($this->reportable_type) {
            'spot' => route('spots.community.edit', $subject->id),
            'zone' => route('zones.community.edit', ['spot' => $subject->spot_id, 'zone' => $subject->id]),
            'route', 'boulder' => ($zone = Zone::find($subject->zone_id))
                ? route('climbs.community.edit', ['spot' => $zone->spot_id, 'zone' => $zone->id, 'climb' => $subject->id])
                : null,
            'entry' => Auth::user()?->can('update', $subject) ? route('blog.edit', $subject->id) : null,
            default => null,
        };
    }
}
