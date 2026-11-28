<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Spot;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Historial público de cambios (por sector y de todo el sitio) y revertir/restaurar (moderadores y superusuarios).
 */
class ActivityController extends Controller
{
    // Historial de un sector: el sector, sus zonas y sus vías/boulders (incluye lo que está en la papelera)
    public function spot(int $spot)
    {
        $spot = Spot::withTrashed()->findOrFail($spot);

        $activities = Activity::public()->where('spot_id', $spot->id)
            ->with(['user.profile', 'subject'])
            ->latest('id')
            ->paginate(30);
        Activity::preloadSubjectUrls($activities);

        return view('community.history', [
            'spot' => $spot,
            'activities' => $activities,
            'title' => "Historial · {$spot->name}",
        ]);
    }

    // Aportes de un usuario (público: se enlaza desde su perfil)
    public function user(int $id)
    {
        $user = User::findOrFail($id);

        $activities = Activity::public()->where('user_id', $user->id)
            ->with(['user.profile', 'subject', 'spot'])
            ->latest('id')
            ->paginate(30);
        Activity::preloadSubjectUrls($activities);

        // Moderación: sectores donde editó, para revertir sus aportes en bloque
        $userSpots = Auth::user()?->canModerate()
            ? Spot::withTrashed()->whereIn('id', Activity::public()->where('user_id', $user->id)->whereNotNull('spot_id')->select('spot_id'))
                ->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('community.history', [
            'user' => $user,
            'activities' => $activities,
            'userSpots' => $userSpots,
            'title' => "Aportes de {$user->username}",
        ]);
    }

    // Cambios recientes de todos los sectores
    public function index()
    {
        $activities = Activity::public()->with(['user.profile', 'subject', 'spot'])
            ->latest('id')
            ->paginate(30);
        Activity::preloadSubjectUrls($activities);

        return view('community.history', [
            'spot' => null,
            'activities' => $activities,
            'title' => 'Actividad reciente',
        ]);
    }

    public function revert(Request $request, Activity $activity)
    {
        abort_unless(Auth::user()?->canModerate(), 403);

        if (! $activity->isRevertible()) {
            toast('Este cambio ya no se puede revertir.', 'error');

            return back();
        }

        $kind = match (true) {
            $activity->event === 'deleted' => 'restore',
            $activity->isRestoreRevert() => 'undo-restore',
            $activity->event === 'reverted' => 'undo-revert',
            default => 'revert',
        };
        $result = $activity->revert(self::selectedFields($request));
        $isEdit = in_array($kind, ['revert', 'undo-revert'], true);

        // El resultado queda arriba en el historial con su botón «Deshacer», por si fue un error
        toast(match ($kind) {
            'restore' => 'Restaurado desde la papelera. Si fue un error, puedes deshacerlo desde el historial.',
            'undo-restore' => 'Restauración deshecha: volvió a la papelera.',
            default => self::revertMessage($activity, $result, $kind === 'undo-revert'),
        }, ! $isEdit || $result['reverted'] ? 'success' : 'error');

        return back();
    }

    // Revertir en bloque los aportes de un usuario (vandalismo), desde su página de aportes
    public function revertUser(Request $request, int $id)
    {
        abort_unless(Auth::user()?->canModerate(), 403);
        $user = User::findOrFail($id);

        $data = $request->validate([
            'spot_id' => ['nullable', 'integer'],
            'since' => ['nullable', 'date'],
            'trash_created' => ['nullable', 'boolean'],
        ]);

        $summary = Activity::revertUserChanges(
            $user,
            $data['spot_id'] ?? null,
            isset($data['since']) ? Carbon::parse($data['since'])->startOfDay() : null,
            (bool) ($data['trash_created'] ?? false),
        );

        if (! $summary['edits'] && ! $summary['trashed']) {
            toast('No había aportes de ' . $user->username . ' para revertir con ese filtro.', 'error');

            return back();
        }

        $parts = array_filter([
            $summary['edits'] ? $summary['edits'] . ' ' . ($summary['edits'] === 1 ? 'edición revertida' : 'ediciones revertidas') : null,
            $summary['trashed'] ? $summary['trashed'] . ' ' . ($summary['trashed'] === 1 ? 'elemento enviado' : 'elementos enviados') . ' a la papelera' : null,
            $summary['skipped'] ? $summary['skipped'] . ' ' . ($summary['skipped'] === 1 ? 'campo no se tocó' : 'campos no se tocaron') . ' porque alguien los editó después' : null,
        ]);
        toast(Str::ucfirst(implode('; ', $parts)) . '. Cada cambio se puede deshacer desde el historial.');

        return back();
    }

    /** Campos elegidos en el diálogo de revertir (null: todos los que se puedan). */
    public static function selectedFields(Request $request): ?array
    {
        return $request->has('fields') ? array_values(array_filter((array) $request->input('fields'), 'is_string')) : null;
    }

    /** "Cambio revertido (Nombre, Región). No se tocó Foto: la editó Luis después." */
    public static function revertMessage(Activity $activity, array $result, bool $undo = false): string
    {
        $labels = fn (array $fields) => implode(', ', array_map(fn ($field) => $activity->fieldLabel($field), $fields));

        if (! $result['reverted']) {
            return 'No se revirtió nada: ' . ($result['skipped']
                ? 'todos los campos se editaron después (' . $labels($result['skipped']) . ').'
                : 'no elegiste ningún campo.');
        }

        $message = ($undo ? 'Reversión deshecha' : 'Cambio revertido') . ' (' . $labels($result['reverted']) . ').';
        if ($result['skipped']) {
            $message .= ' No se tocó ' . $labels($result['skipped']) . ': se editó después.';
        }

        return $message . ' Si fue un error, puedes deshacerlo desde el historial.';
    }
}
