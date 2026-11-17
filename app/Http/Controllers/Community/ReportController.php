<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Reportar contenido: usuarios verificados (no moderadores) avisan de problemas en sectores, zonas,
 * vías, boulders, comentarios, entradas del blog o cambios del historial. La bandeja que los
 * atiende es ModerationController.
 */
class ReportController extends Controller
{
    public function store(Request $request, string $type, int $id)
    {
        // Solo los alias definidos como reportables (nada de clases arbitrarias por URL)
        abort_unless(array_key_exists($type, Report::SUBJECT_LABELS), 404);
        abort_unless($request->user()->canReport(), 403);

        $modelClass = Relation::getMorphedModel($type);
        abort_unless($modelClass, 404);

        // No se puede reportar algo que ya no existe o está en la papelera
        $subject = $modelClass::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'reason' => ['required', Rule::in(Report::REASONS)],
            'details' => ['nullable', 'required_if:reason,' . Report::REASON_OTHER, 'string', 'max:500'],
        ], [
            'reason.required' => 'Elige qué problema encontraste.',
            'reason.in' => 'Elige una de las opciones.',
            'details.required_if' => 'Cuéntanos cuál es el problema.',
            'details.max' => 'Los detalles pueden tener hasta 500 caracteres.',
        ]);

        // Errores en el bag "report": el diálogo se reabre con ellos (partials/report-dialog)
        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'report')
                ->withInput($request->only('reason', 'details'))
                ->with('report_dialog', [
                    'url' => $request->url(),
                    'subject' => str($request->input('subject', ''))->limit(120)->toString(),
                ]);
        }

        $validated = $validator->validated();

        $alreadyReported = Report::pending()
            ->where('user_id', $request->user()->id)
            ->for($type, $subject->getKey())
            ->exists();

        if ($alreadyReported) {
            toast('Ya reportaste este contenido. El equipo de moderación lo está revisando.', 'info');

            return back();
        }

        Report::create([
            'user_id' => $request->user()->id,
            'reportable_type' => $type,
            'reportable_id' => $subject->getKey(),
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
        ]);

        toast('Gracias por avisar. El equipo de moderación revisará tu reporte.');

        return back();
    }
}
