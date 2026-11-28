<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\UniqueIgnoringCase;
use App\Models\Grade;
use App\Models\GradeSystem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Catálogo de grados (/admin/grados): búsqueda, filtros por disciplina y sistema, activos/retirados.
 * Eliminar = retirar (papelera): deja de ser asignable, pero las vías/boulders que lo tienen lo siguen mostrando.
 */
class GradeController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $retired = $request->query('estado') === 'retirados';
        // (string): sin el filtro, query() es null y array_key_exists(null, …) está obsoleto en PHP 8.4+
        $discipline = array_key_exists((string) $request->query('disciplina'), GradeSystem::DISCIPLINES) ? $request->query('disciplina') : null;
        $systems = GradeSystem::withTrashed()->orderBy('discipline')->orderBy('name')->get();
        $system = $systems->firstWhere('id', (int) $request->query('sistema'));
        // Un sistema de otra disciplina no aplica: se ignora
        if ($system && $discipline && $system->discipline !== $discipline) {
            $system = null;
        }

        $base = fn () => Grade::query()
            ->when($retired, fn ($q) => $q->onlyTrashed())
            ->when($search !== '', fn ($q) => $q->whereSearch('grades.name', $search));

        $grades = $base()
            ->when($discipline, fn ($q) => $q->whereHas('system', fn ($s) => $s->where('discipline', $discipline)))
            ->when($system, fn ($q) => $q->where('grade_system_id', $system->id))
            ->with('system')
            ->withCount([
                'boulders' => fn ($q) => $q->withTrashed(),
                'climbingRoutes' => fn ($q) => $q->withTrashed(),
            ])
            ->join('grade_systems', 'grade_systems.id', '=', 'grades.grade_system_id')
            ->orderBy('grade_systems.discipline')->orderBy('grade_systems.name')->orderBy('grades.difficulty')
            ->select('grades.*')
            ->paginate(50)
            ->withQueryString();

        // Conteos de los chips (respetan búsqueda y estado; los de sistema, también la disciplina)
        $perSystem = $base()->toBase()->selectRaw('grade_system_id, count(*) as total')->groupBy('grade_system_id')->pluck('total', 'grade_system_id');
        $disciplineCounts = collect(GradeSystem::DISCIPLINES)->map(
            fn ($label, $key) => $systems->where('discipline', $key)->sum(fn ($s) => $perSystem[$s->id] ?? 0)
        );
        $chipSystems = $systems->when($discipline, fn ($c) => $c->where('discipline', $discipline))
            ->filter(fn ($s) => ! $s->trashed() || ($perSystem[$s->id] ?? 0) > 0);
        $statusCounts = [
            'activos' => Grade::count(),
            'retirados' => Grade::onlyTrashed()->count(),
        ];

        // Sistemas activos por disciplina: columna de equivalencias y select del diálogo
        $activeSystems = $systems->reject->trashed();

        return view('admin.grades.index', compact(
            'grades', 'search', 'retired', 'discipline', 'system', 'systems', 'perSystem',
            'disciplineCounts', 'chipSystems', 'statusCounts', 'activeSystems'
        ));
    }

    public function store(Request $request)
    {
        $grade = Grade::create($this->validated($request));
        toast("Grado «{$grade->fullName()}» creado.");

        return redirect()->route('admin.grades.index', ['sistema' => $grade->grade_system_id]);
    }

    public function update(Request $request, Grade $grade)
    {
        $grade->update($this->validated($request, $grade));
        toast("Grado «{$grade->fullName()}» actualizado.");

        return redirect()->route('admin.grades.index', ['sistema' => $grade->grade_system_id]);
    }

    public function destroy(Grade $grade)
    {
        $used = $grade->usageCount();
        $grade->delete();

        toast("Grado «{$grade->fullName()}» retirado." . ($used
            ? ' Se sigue mostrando en '.Grade::climbCountText($used, $grade->discipline()).'.'
            : ''));

        return back();
    }

    public function restore(int $id)
    {
        $grade = Grade::onlyTrashed()->findOrFail($id);
        $grade->restore();

        toast("Grado «{$grade->fullName()}» restaurado." . ($grade->system->trashed()
            ? ' Su sistema sigue retirado: restáuralo para poder asignarlo.'
            : ''));

        return back();
    }

    private function validated(Request $request, ?Grade $grade = null): array
    {
        $systemId = (int) $request->input('grade_system_id');

        return $request->validate([
            // Al editar se puede dejar en su sistema aunque esté retirado
            'grade_system_id' => ['required', 'integer', Rule::exists('grade_systems', 'id')
                ->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('id', $grade?->grade_system_id))],
            'name' => [
                'required', 'string', 'max:20',
                (new UniqueIgnoringCase('grades'))->where('grade_system_id', $systemId)->ignore($grade?->id),
                function ($attribute, $value, $fail) use ($systemId) {
                    if (Grade::onlyTrashed()->where('grade_system_id', $systemId)->whereRaw('lower(name) = ?', [mb_strtolower($value)])->exists()) {
                        $fail('Hay un grado retirado con ese nombre en este sistema: restáuralo desde «Retirados».');
                    }
                },
            ],
            'difficulty' => ['required', 'integer', 'min:0', 'max:65535'],
        ], [], [
            'grade_system_id' => 'sistema',
            'difficulty' => 'dificultad',
        ]);
    }
}
