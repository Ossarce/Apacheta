<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Spot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CommentController extends Controller
{
    // Errores en su propia bolsa ("comments") con el texto de vuelta: el formulario los muestra (partials/comments).
    // Un comentario solo de espacios pasa el required del navegador, pero TrimStrings lo deja en null.
    private function validateComment(Request $request, string $anchor): ?RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'comment.content' => 'required|string|max:150',
        ], [
            'comment.content.required' => 'Escribe algo antes de publicar.',
            'comment.content.max' => 'Máximo 150 caracteres.',
        ]);

        if ($validator->fails()) {
            return redirect()->to(Str::before(url()->previous(), '#') . '#' . $anchor)
                ->withInput()
                ->withErrors(['content' => $validator->errors()->first('comment.content')], 'comments');
        }

        return null;
    }

    public function storeSpotComment(Request $request, $spotId) {
        $spot = Spot::findOrFail($spotId);

        if ($failed = $this->validateComment($request, 'comment-new-form')) {
            return $failed;
        }

        $comment = $spot->comments()->create([
            'user_id' => Auth::id(),
            'comment' => $request->input('comment.content'),
        ]);

        toast('Tu comentario ha sido publicado.');

        // Directo al comentario nuevo, no al inicio de la página
        return redirect()->to(route('public.spot', $spotId) . '#comment-' . $comment->id);
    }

    public function storeReplyComment(Request $request, $commentId) {
        $parentComment = Comment::findOrFail($commentId);

        if ($failed = $this->validateComment($request, 'reply-form-' . $parentComment->id)) {
            return $failed;
        }

        // Un solo nivel: si se responde a una respuesta, se cuelga del comentario raíz
        if($parentComment->parent_id) {
            $parentComment = Comment::findOrFail($parentComment->parent_id);
        }

        $reply = $parentComment->replies()->create([
            'user_id' => Auth::id(),
            'comment' => $request->input('comment.content'),
            'commentable_id' => $parentComment->commentable_id,
            'commentable_type' => $parentComment->commentable_type,
        ]);

        toast('Tu respuesta ha sido publicada.');

        // A la respuesta nueva: el JS abre su hilo (las respuestas parten plegadas) y la lleva a la vista
        return redirect()->to(Str::before(url()->previous(), '#') . '#comment-' . $reply->id);
    }

    // public function updateComment(Request $request, $commentId) {
    //     $request->validate([
    //         'comment.content' => 'required|string|max:150'
    //     ]);


    // }

    public function deleteComment($commentId) {
        $comment = Comment::findOrFail($commentId);

        // El autor o moderación (CommentPolicy). Va a la papelera: moderación puede restaurarlo
        if(! Auth::user()?->can('delete', $comment)) {
            // Por AJAX (SweetAlert) responde 403 sin dejar un toast en sesión para la página siguiente
            if(request()->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'No puedes eliminar comentarios de otros usuarios.'], 403);
            }

            toast('No puedes eliminar comentarios de otros usuarios.', 'error');
            return redirect()->back();
        }

        $comment->delete();

        if(request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Comentario eliminado correctamente'
            ]);
        }

        toast('Comentario eliminado.');

        return redirect()->back();
    }
}
