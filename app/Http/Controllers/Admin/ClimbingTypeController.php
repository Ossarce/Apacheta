<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClimbingType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Catálogo de tipos de escalada. Eliminar = retirar (papelera): deja de ofrecerse en los formularios,
 * pero los sectores que ya lo tienen lo siguen mostrando. Se puede restaurar desde "Retirados".
 */
class ClimbingTypeController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $retired = $request->query('estado') === 'retirados';

        $types = ClimbingType::query()
            ->when($retired, fn ($q) => $q->onlyTrashed())
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->withCount('spots')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'activos' => ClimbingType::count(),
            'retirados' => ClimbingType::onlyTrashed()->count(),
        ];

        return view('admin.climbing_types.index', compact('types', 'search', 'retired', 'counts'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        ClimbingType::create($data);
        toast("Tipo «{$data['name']}» creado.");

        return redirect()->route('admin.climbing-types.index');
    }

    public function update(Request $request, ClimbingType $climbingType)
    {
        $data = $this->validated($request, $climbingType);

        if ($data['name'] !== $climbingType->name && ($blocker = $climbingType->changeBlocker())) {
            toast($blocker, 'error');

            return back();
        }

        $climbingType->update($data);
        toast("Tipo «{$climbingType->name}» actualizado.");

        return redirect()->route('admin.climbing-types.index');
    }

    public function destroy(ClimbingType $climbingType)
    {
        if ($blocker = $climbingType->changeBlocker()) {
            toast($blocker, 'error');

            return back();
        }

        $climbingType->delete();
        toast("Tipo «{$climbingType->name}» retirado. Los sectores que lo usan lo siguen mostrando.");

        return redirect()->route('admin.climbing-types.index');
    }

    public function restore(int $id)
    {
        $type = ClimbingType::onlyTrashed()->findOrFail($id);
        $type->restore();
        toast("Tipo «{$type->name}» restaurado.");

        return redirect()->route('admin.climbing-types.index');
    }

    private function validated(Request $request, ?ClimbingType $type = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:60',
                Rule::unique('climbing_types', 'name')->ignore($type?->id)->whereNull('deleted_at'),
                function ($attribute, $value, $fail) {
                    if (ClimbingType::onlyTrashed()->where('name', $value)->exists()) {
                        $fail('Hay un tipo retirado con ese nombre: restáuralo desde «Retirados».');
                    }
                },
            ],
        ]);
    }
}
