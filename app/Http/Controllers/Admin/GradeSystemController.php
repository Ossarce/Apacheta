<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\UniqueIgnoringCase;
use App\Models\GradeSystem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Sistemas de graduación (/admin/sistemas-de-graduacion). Retirar uno oculta sus grados de los formularios;
 * lo ya graduado con ellos se sigue mostrando. La disciplina no cambia si sus grados están en uso.
 */
class GradeSystemController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $retired = $request->query('estado') === 'retirados';

        $systems = GradeSystem::query()
            ->when($retired, fn ($q) => $q->onlyTrashed())
            ->when($search !== '', fn ($q) => $q->whereSearch('name', $search))
            ->withCount('grades')
            ->orderBy('discipline')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'activos' => GradeSystem::count(),
            'retirados' => GradeSystem::onlyTrashed()->count(),
        ];

        return view('admin.grade_systems.index', compact('systems', 'search', 'retired', 'counts'));
    }

    public function store(Request $request)
    {
        $system = GradeSystem::create($this->validated($request));
        toast("Sistema «{$system->name}» creado. Ahora agrégale sus grados.");

        return redirect()->route('admin.grades.index', ['sistema' => $system->id]);
    }

    public function update(Request $request, GradeSystem $gradeSystem)
    {
        $data = $this->validated($request, $gradeSystem);

        if ($data['discipline'] !== $gradeSystem->discipline && ($blocker = $gradeSystem->disciplineBlocker())) {
            toast($blocker, 'error');

            return back();
        }

        $gradeSystem->update($data);
        toast("Sistema «{$gradeSystem->name}» actualizado.");

        return redirect()->route('admin.grade-systems.index');
    }

    public function destroy(GradeSystem $gradeSystem)
    {
        $gradeSystem->delete();
        toast("Sistema «{$gradeSystem->name}» retirado: sus grados ya no se ofrecen al graduar.");

        return redirect()->route('admin.grade-systems.index');
    }

    public function restore(int $id)
    {
        $system = GradeSystem::onlyTrashed()->findOrFail($id);
        $system->restore();
        toast("Sistema «{$system->name}» restaurado.");

        return redirect()->route('admin.grade-systems.index');
    }

    private function validated(Request $request, ?GradeSystem $system = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:60',
                (new UniqueIgnoringCase('grade_systems'))->ignore($system?->id),
                function ($attribute, $value, $fail) {
                    if (GradeSystem::onlyTrashed()->whereRaw('lower(name) = ?', [mb_strtolower($value)])->exists()) {
                        $fail('Hay un sistema retirado con ese nombre: restáuralo desde «Retirados».');
                    }
                },
            ],
            'discipline' => ['required', Rule::in(array_keys(GradeSystem::DISCIPLINES))],
        ], [], [
            'discipline' => 'disciplina',
        ]);
    }
}
