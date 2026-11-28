<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Boulder;
use App\Models\ClimbingRoute;
use App\Models\Comment;
use App\Models\Entry;
use App\Models\Report;
use App\Models\Spot;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Área de moderación (/moderacion, moderadores y superusuarios):
 * - Reportes: los pendientes agrupados por contenido; desde ahí se edita, se envía a la papelera,
 *   se revierte un cambio o se cierra el grupo (resuelto/descartado) con una nota. Se pueden reabrir.
 * - Papelera: sectores, zonas, vías, boulders y comentarios eliminados, con "Restaurar".
 */
class ModerationController extends Controller
{
    // Tipos de la papelera, en el orden de las pestañas
    public const TRASH_TYPES = [
        'spot' => 'Sectores',
        'zone' => 'Zonas',
        'route' => 'Vías',
        'boulder' => 'Boulders',
        'comment' => 'Comentarios',
    ];

    public function reports(Request $request)
    {
        $status = $request->query('estado', 'pendiente');
        abort_unless(array_key_exists($status, Report::STATUSES), 404);

        $counts = [
            'pendiente' => Report::pendingSubjectsCount(),
            'resuelto' => Report::where('status', 'resuelto')->count(),
            'descartado' => Report::where('status', 'descartado')->count(),
        ];

        if ($status !== 'pendiente') {
            $reports = Report::with(['user', 'resolver', 'reportable'])
                ->where('status', $status)
                ->latest('resolved_at')
                ->latest('id')
                ->paginate(20)
                ->withQueryString();

            return view('community.moderation.reports', compact('status', 'counts', 'reports'));
        }

        // Una fila por contenido: los más reportados primero, luego los más recientes
        $groups = Report::pending()
            ->select('reportable_type', 'reportable_id')
            ->selectRaw('COUNT(*) as total, MAX(created_at) as last_reported_at')
            ->groupBy('reportable_type', 'reportable_id')
            ->orderByDesc('total')
            ->orderByDesc('last_reported_at')
            ->paginate(10)
            ->withQueryString();

        // Los reportes de los grupos de esta página, en una sola consulta
        $reports = $groups->isEmpty() ? collect() : Report::pending()
            ->with(['user', 'reportable'])
            ->where(function ($query) use ($groups) {
                foreach ($groups as $group) {
                    $query->orWhere(fn ($q) => $q->for($group->reportable_type, $group->reportable_id));
                }
            })
            ->latest('id')
            ->get()
            ->groupBy(fn ($report) => "{$report->reportable_type}:{$report->reportable_id}");

        foreach ($groups as $group) {
            $group->setRelation('reports', $reports->get("{$group->reportable_type}:{$group->reportable_id}", collect()));
        }

        return view('community.moderation.reports', compact('status', 'counts', 'groups'));
    }

    // Cerrar todos los reportes pendientes de un contenido
    public function close(Request $request, string $type, int $id)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['resuelto', 'descartado'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $closed = Report::pending()->for($type, $id)->update([
            'status' => $validated['status'],
            'resolution_note' => $validated['note'] ?? null,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
            'updated_at' => now(),
        ]);

        if (! $closed) {
            toast('Estos reportes ya los atendió otra persona.', 'info');
        } else {
            toast($validated['status'] === 'resuelto'
                ? ($closed === 1 ? 'Reporte resuelto.' : "{$closed} reportes resueltos.")
                : ($closed === 1 ? 'Reporte descartado.' : "{$closed} reportes descartados."));
        }

        return redirect()->route('moderation.reports');
    }

    // Enviar a la papelera el contenido reportado (sus reportes se cierran solos: Auditable / Comment)
    public function trashSubject(string $type, int $id)
    {
        abort_unless(in_array($type, Report::TRASHABLE, true), 404);

        $subject = $this->findSubject($type, $id);
        Gate::authorize('delete', $subject);
        $subject->delete();

        toast(Report::subjectLabelFor($type) . ' enviado a la papelera. Puedes restaurarlo desde la papelera.');

        return redirect()->route('moderation.reports');
    }

    // Eliminar un artículo del blog reportado (no tiene papelera): Entry::booted cierra sus reportes y borra la imagen
    public function deleteEntry(Entry $entry)
    {
        Gate::authorize('delete', $entry);
        $entry->delete();

        toast("Artículo «{$entry->title}» eliminado. Sus reportes quedaron resueltos.");

        return redirect()->route('moderation.reports');
    }

    // Revertir un cambio del historial que fue reportado (Activity::revert cierra sus reportes)
    public function revertActivity(Request $request, Activity $activity)
    {
        if (! $activity->isRevertible()) {
            toast('Este cambio ya no se puede revertir (quizá se editó de nuevo o el elemento ya no existe).', 'error');

            return back();
        }

        $result = $activity->revert(ActivityController::selectedFields($request));
        toast(ActivityController::revertMessage($activity, $result), $result['reverted'] ? 'success' : 'error');

        return redirect()->route('moderation.reports');
    }

    public function reopen(Report $report)
    {
        if ($report->isPending()) {
            return back();
        }

        $report->update([
            'status' => 'pendiente',
            'resolution_note' => null,
            'resolved_by' => null,
            'resolved_at' => null,
        ]);

        toast('Reporte reabierto.');

        return back();
    }

    public function trash(Request $request)
    {
        $type = $request->query('tipo', 'spot');
        abort_unless(array_key_exists($type, self::TRASH_TYPES), 404);

        $counts = collect(self::TRASH_TYPES)->map(fn ($label, $key) => $this->trashQuery($key)->count());

        $items = $this->trashQuery($type)
            ->latest('deleted_at')
            ->paginate(20)
            ->withQueryString();

        // Quién lo eliminó: el último "deleted" del historial (los comentarios guardan deleted_by)
        $deletedBy = $type === 'comment' ? collect() : Activity::with('user')
            ->where('subject_type', $type)
            ->whereIn('subject_id', $items->pluck('id'))
            ->where('event', 'deleted')
            ->orderBy('id')
            ->get()
            ->keyBy('subject_id')
            ->map(fn ($activity) => $activity->user);

        return view('community.moderation.trash', compact('type', 'counts', 'items', 'deletedBy'));
    }

    public function restore(string $type, int $id)
    {
        abort_unless(array_key_exists($type, self::TRASH_TYPES), 404);

        $subject = $this->findSubject($type, $id, onlyTrashed: true);
        Gate::authorize('restore', $subject);

        if ($blocker = $this->restoreBlocker($type, $subject)) {
            toast($blocker, 'error');

            return back();
        }

        $subject->restore();

        toast(Report::subjectLabelFor($type) . ' restaurado.');

        return back();
    }

    private function findSubject(string $type, int $id, bool $onlyTrashed = false): Model
    {
        $class = Relation::getMorphedModel($type);
        abort_unless($class, 404);

        return $onlyTrashed ? $class::onlyTrashed()->findOrFail($id) : $class::findOrFail($id);
    }

    private function trashQuery(string $type)
    {
        $withParents = ['zone' => fn ($q) => $q->withTrashed(), 'zone.spot' => fn ($q) => $q->withTrashed()];

        return match ($type) {
            'spot' => Spot::onlyTrashed(),
            'zone' => Zone::onlyTrashed()->with(['spot' => fn ($q) => $q->withTrashed()]),
            'route' => ClimbingRoute::onlyTrashed()->with($withParents),
            'boulder' => Boulder::onlyTrashed()->with($withParents),
            // commentable withTrashed: si el sector también está en la papelera, el comentario no pierde su contexto
            'comment' => Comment::removedByModeration()->with(['user', 'deletedBy', 'commentable' => fn ($q) => $q->withTrashed()]),
        };
    }

    // Algo dentro de un padre en la papelera no se ve aunque se restaure: primero el padre
    private function restoreBlocker(string $type, Model $subject): ?string
    {
        if ($type === 'zone') {
            $spot = Spot::withTrashed()->find($subject->spot_id);

            return $spot?->trashed() ? "Restaura primero el sector {$spot->name}." : null;
        }

        if (in_array($type, ['route', 'boulder'], true)) {
            $zone = Zone::withTrashed()->find($subject->zone_id);
            if ($zone?->trashed()) {
                return "Restaura primero la zona {$zone->name}.";
            }
            $spot = $zone ? Spot::withTrashed()->find($zone->spot_id) : null;

            return $spot?->trashed() ? "Restaura primero el sector {$spot->name}." : null;
        }

        return $type === 'comment' ? $subject->restoreBlocker() : null;
    }
}
