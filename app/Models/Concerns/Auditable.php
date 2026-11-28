<?php

namespace App\Models\Concerns;

use App\Models\Activity;
use App\Models\Report;
use Illuminate\Support\Facades\Auth;

/**
 * Registra en activity_log cada alta, edición, eliminación (papelera) y restauración del modelo:
 * quién (usuario autenticado), qué (campos antes → después) y cuándo. Lo usan Spot, Zone,
 * ClimbingRoute y Boulder, así que cubre tanto la edición comunitaria como el admin.
 *
 * El modelo puede definir auditSpotId(): el sector al que pertenece (para el historial por sector), y
 * auditVisibility(): "public" (historial de la comunidad, por defecto) o "admin" (catálogos como grados o
 * tipos de escalada, que solo ve el panel de administración).
 */
trait Auditable
{
    // Campos que no se auditan
    protected array $auditIgnore = ['id', 'created_at', 'updated_at', 'deleted_at'];

    protected static function bootAuditable(): void
    {
        static::created(fn ($model) => $model->recordActivity('created', $model->auditSnapshot(asChanges: true)));

        static::updated(function ($model) {
            $changes = [];
            foreach ($model->getChanges() as $field => $new) {
                if (in_array($field, $model->auditIgnore, true)) {
                    continue;
                }
                // Booleanos como 0/1: false (formulario) y 0 (base) son el mismo valor
                $old = is_bool($old = $model->getRawOriginal($field)) ? (int) $old : $old;
                $new = is_bool($new) ? (int) $new : $new;
                if ((string) $old !== (string) $new) {
                    $changes[$field] = [$old, $new];
                }
            }
            if ($changes) {
                $model->recordActivity('updated', $changes);
            }
        });

        // Con SoftDeletes, "deleted" es mandarlo a la papelera: se guarda una foto completa.
        // Sus reportes pendientes se cierran (da igual si se eliminó desde la bandeja, la página o el admin).
        static::deleted(function ($model) {
            $model->recordActivity('deleted', $model->auditSnapshot(asChanges: false));
            Report::closeFor($model, 'Contenido enviado a la papelera');
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($model) => $model->recordActivity('restored', null));
        }
    }

    public function activities()
    {
        return $this->morphMany(Activity::class, 'subject')->latest('id');
    }

    public function auditSpotId(): ?int
    {
        return null;
    }

    public function auditVisibility(): string
    {
        return Activity::VISIBILITY_PUBLIC;
    }

    protected function recordActivity(string $event, ?array $changes): void
    {
        Activity::create([
            'user_id' => Auth::id(),
            'subject_type' => $this->getMorphClass(),
            'subject_id' => $this->getKey(),
            'spot_id' => $this->auditSpotId(),
            // Un revert/restore hecho desde el historial se registra como "reverted"
            'event' => Activity::overrideEvent($event),
            'changes' => $changes,
            'visibility' => $this->auditVisibility(),
        ]);
    }

    /**
     * Atributos actuales. Para "created" en formato {campo: [null, valor]}; para "deleted" {campo: valor}.
     */
    protected function auditSnapshot(bool $asChanges): array
    {
        $attributes = collect($this->getAttributes())
            ->except($this->auditIgnore)
            ->reject(fn ($value) => $value === null || $value === '');

        return $asChanges
            ? $attributes->map(fn ($value) => [null, $value])->all()
            : $attributes->all();
    }
}
