<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Spot;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Comentarios del panel /admin: todos los del sitio con su contexto, reportes pendientes y estado.
 * Papelera y restaurar siguen las mismas reglas que /moderacion (CommentPolicy, Comment::restoreBlocker;
 * los reportes se cierran solos al enviar a la papelera). Los que borró su autor no se restauran.
 */
class CommentController extends Controller
{
    public const STATUSES = [
        'visibles' => 'Visibles',
        'reportados' => 'Con reportes',
        'papelera' => 'En la papelera',
    ];

    public const TYPES = [
        'spot' => 'Sectores',
        'entry' => 'Blog',
    ];

    public function index(Request $request)
    {
        $status = $request->query('estado', 'visibles');
        abort_unless(array_key_exists($status, self::STATUSES), 404);
        $type = $request->query('tipo');
        abort_if($type && ! array_key_exists($type, self::TYPES), 404);
        $search = trim((string) $request->query('q', ''));

        $counts = collect(self::STATUSES)->map(fn ($label, $key) => $this->statusQuery($key)->count());

        $comments = $this->statusQuery($status)
            ->when($type, fn ($query) => $query->where('commentable_type', $type))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('comment', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$search}%"))))
            ->with([
                'user',
                'deletedBy',
                'parent' => fn ($q) => $q->withTrashed()->with('user'),
                // Sector en la papelera: se muestra igual, marcado
                'commentable' => fn (MorphTo $morphTo) => $morphTo->constrain([
                    Spot::class => fn ($q) => $q->withTrashed(),
                ]),
            ])
            ->withCount(['reports as pending_reports_count' => fn ($q) => $q->pending()])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.comments.index', compact('comments', 'status', 'type', 'search', 'counts'));
    }

    public function trash(Comment $comment)
    {
        Gate::authorize('delete', $comment);
        $comment->delete();

        toast('Comentario enviado a la papelera.');

        return back();
    }

    public function restore(int $id)
    {
        $comment = Comment::removedByModeration()->findOrFail($id);
        Gate::authorize('restore', $comment);

        if ($blocker = $comment->restoreBlocker()) {
            toast($blocker, 'error');

            return back();
        }

        $comment->restore();
        toast('Comentario restaurado.');

        return back();
    }

    private function statusQuery(string $status)
    {
        return match ($status) {
            'visibles' => Comment::query(),
            'reportados' => Comment::whereHas('reports', fn ($q) => $q->pending()),
            'papelera' => Comment::removedByModeration(),
        };
    }
}
