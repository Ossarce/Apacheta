<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;

/**
 * Actividad de todo el sitio para el superusuario (/admin/actividad): la pública (sectores, zonas, vías)
 * y la de administración (grados, sistemas de graduación, tipos de escalada), que la comunidad no ve.
 */
class ActivityController extends Controller
{
    public const SUBJECT_FILTERS = [
        'spot' => 'Sectores',
        'zone' => 'Zonas',
        'route' => 'Vías',
        'boulder' => 'Boulders',
        'grade' => 'Grados',
        'grade_system' => 'Sistemas de graduación',
        'climbing_type' => 'Tipos de escalada',
    ];

    public function __invoke(Request $request)
    {
        $visibility = in_array($request->query('visibilidad'), [Activity::VISIBILITY_PUBLIC, Activity::VISIBILITY_ADMIN], true)
            ? $request->query('visibilidad')
            : null;
        $type = array_key_exists((string) $request->query('tipo'), self::SUBJECT_FILTERS) ? $request->query('tipo') : null;
        $search = trim((string) $request->query('q', ''));

        $activities = Activity::query()
            ->when($visibility, fn ($q) => $q->where('visibility', $visibility))
            ->when($type, fn ($q) => $q->where('subject_type', $type))
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->whereSearch('username', $search)))
            ->with(['user.profile', 'subject', 'spot'])
            ->latest('id')
            ->paginate(30)
            ->withQueryString();
        Activity::preloadSubjectUrls($activities);

        $counts = Activity::query()
            ->when($type, fn ($q) => $q->where('subject_type', $type))
            ->selectRaw('visibility, count(*) as total')
            ->groupBy('visibility')
            ->pluck('total', 'visibility');

        return view('admin.activity.index', compact('activities', 'visibility', 'type', 'search', 'counts'));
    }
}
