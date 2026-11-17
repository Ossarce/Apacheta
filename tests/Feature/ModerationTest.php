<?php

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Report;
use App\Models\Spot;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Support\Facades\Storage;

// Área de moderación: roles, bandeja de reportes agrupada y papelera

beforeEach(function () {
    Storage::fake('s3');
    seedClimbingCatalog();
});

function reportOn($subject, ?User $by = null, string $reason = 'Vandalismo'): Report
{
    return Report::create([
        'user_id' => ($by ?? User::factory()->create())->id,
        'reportable_type' => $subject->getMorphClass(),
        'reportable_id' => $subject->getKey(),
        'reason' => $reason,
        'details' => 'Revisar por favor',
    ]);
}

// --- Roles y acceso ---

test('los roles definen quién edita, quién modera y quién administra', function () {
    $user = User::factory()->create();
    $moderator = User::factory()->moderator()->create();
    $superuser = User::factory()->superuser()->create();
    $spot = makeSpot();

    expect($user->canModerate())->toBeFalse()
        ->and($user->canReport())->toBeTrue()
        ->and($user->can('update', $spot))->toBeTrue()
        ->and($user->can('delete', $spot))->toBeFalse()
        ->and($moderator->canModerate())->toBeTrue()
        ->and($moderator->canReport())->toBeFalse()
        ->and($moderator->can('delete', $spot))->toBeTrue()
        ->and($moderator->can('restore', $spot))->toBeTrue()
        ->and($moderator->can('forceDelete', $spot))->toBeFalse()
        ->and($superuser->can('forceDelete', $spot))->toBeTrue()
        ->and($superuser->roleLabel())->toBe('Superusuario');
});

test('un usuario no entra a moderación; un invitado va a iniciar sesión', function () {
    $this->get('/moderacion/reportes')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/moderacion/reportes')->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/moderacion/papelera')->assertForbidden();
});

test('un moderador entra a moderación pero no al panel /admin', function () {
    $moderator = User::factory()->moderator()->create();

    $this->actingAs($moderator)->get('/moderacion/reportes')->assertOk();
    $this->actingAs($moderator)->get('/admin')->assertRedirect(route('public.home'));
    $superuser = User::factory()->superuser()->create();
    $this->actingAs($superuser)->get('/admin')->assertOk()->assertSee('0 <span>contenidos con reportes pendientes</span>', false);
});

test('el menú de usuario muestra a moderación cuántos contenidos tienen reportes', function () {
    $spot = makeSpot();
    reportOn($spot);
    reportOn($spot);

    $this->actingAs(User::factory()->moderator()->create())->get('/spots')
        ->assertSee('1 contenido reportado')
        ->assertSee(route('moderation.reports'), false);
    $this->actingAs(User::factory()->create())->get('/spots')
        ->assertDontSee(route('moderation.reports'), false);
});

// --- Bandeja ---

test('la bandeja agrupa los reportes del mismo contenido', function () {
    $spot = makeSpot(['name' => 'Petorca']);
    $other = makeSpot(['name' => 'Las Chilcas']);
    reportOn($spot, reason: 'Vandalismo');
    reportOn($spot, reason: 'Vandalismo');
    reportOn($spot, reason: 'Duplicado');
    reportOn($other);

    $this->actingAs(User::factory()->moderator()->create())->get('/moderacion/reportes')
        ->assertOk()
        ->assertSeeInOrder(['Petorca', '3 reportes', 'Las Chilcas', '1 reporte'])
        ->assertSee('Vandalismo')
        ->assertSee('×2');
});

test('resolver un grupo con nota cierra todos sus reportes y guarda quién lo hizo', function () {
    $spot = makeSpot();
    reportOn($spot);
    reportOn($spot);
    $untouched = reportOn(makeSpot(['name' => 'Otro']));
    $moderator = User::factory()->moderator()->create();

    $this->actingAs($moderator)
        ->patch("/moderacion/reportes/spot/{$spot->id}", ['status' => 'resuelto', 'note' => 'Corregí el acceso.'])
        ->assertRedirect(route('moderation.reports'));

    $closed = Report::for('spot', $spot->id)->get();
    expect($closed->pluck('status')->unique()->all())->toBe(['resuelto'])
        ->and($closed->first()->resolution_note)->toBe('Corregí el acceso.')
        ->and($closed->first()->resolved_by)->toBe($moderator->id)
        ->and($untouched->fresh()->status)->toBe('pendiente');

    $this->actingAs($moderator)->get('/moderacion/reportes?estado=resuelto')
        ->assertSee('Corregí el acceso.')
        ->assertSee($moderator->username);
});

test('enviar a la papelera desde la bandeja elimina el contenido y resuelve el grupo', function () {
    $spot = makeSpot();
    $zone = makeZone($spot);
    reportOn($zone);
    reportOn($zone);

    $this->actingAs(User::factory()->moderator()->create())
        ->post("/moderacion/reportes/zone/{$zone->id}/papelera")
        ->assertRedirect(route('moderation.reports'));

    expect(Zone::find($zone->id))->toBeNull()
        ->and(Zone::withTrashed()->find($zone->id))->not->toBeNull()
        ->and(Report::pending()->count())->toBe(0)
        ->and(Report::first()->resolution_note)->toBe('Contenido enviado a la papelera');
});

test('eliminar el contenido por otra vía también cierra sus reportes', function () {
    $spot = makeSpot();
    reportOn($spot);

    $this->actingAs(User::factory()->moderator()->create())->delete("/spots/{$spot->id}");

    expect(Report::pending()->count())->toBe(0);
});

test('revertir un cambio reportado desde la bandeja', function () {
    $spot = makeSpot();
    $this->actingAs(User::factory()->create());
    $spot->update(['name' => 'Vandalizado']);
    $edit = Activity::where('event', 'updated')->first();
    reportOn($edit);

    $this->actingAs(User::factory()->moderator()->create())
        ->post("/moderacion/reportes/cambio/{$edit->id}/revertir")
        ->assertRedirect(route('moderation.reports'));

    expect($spot->fresh()->name)->toBe('Sector de prueba')
        ->and(Report::first()->status)->toBe('resuelto')
        ->and(Report::first()->resolution_note)->toBe('Cambio revertido');
});

test('un moderador elimina un comentario ajeno reportado y queda en la papelera', function () {
    $spot = makeSpot();
    $author = User::factory()->create();
    $comment = Comment::create(['user_id' => $author->id, 'comment' => 'Spam', 'commentable_id' => $spot->id, 'commentable_type' => 'spot']);
    reportOn($comment);
    $moderator = User::factory()->moderator()->create();

    $this->actingAs($moderator)->post("/moderacion/reportes/comment/{$comment->id}/papelera");

    $trashed = Comment::onlyTrashed()->find($comment->id);
    expect($trashed)->not->toBeNull()
        ->and($trashed->deleted_by)->toBe($moderator->id)
        ->and(Report::pending()->count())->toBe(0);

    $this->actingAs($moderator)->get('/moderacion/papelera?tipo=comment')
        ->assertSee('Spam')
        ->assertSee($moderator->username);
});

test('un usuario no puede borrar comentarios ajenos; moderación sí', function () {
    $spot = makeSpot();
    $comment = Comment::create(['user_id' => User::factory()->create()->id, 'comment' => 'Hola', 'commentable_id' => $spot->id, 'commentable_type' => 'spot']);

    $this->actingAs(User::factory()->create())
        ->deleteJson("/comments/{$comment->id}", [], ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertForbidden();

    $this->actingAs(User::factory()->moderator()->create())
        ->deleteJson("/comments/{$comment->id}", [], ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk();

    expect(Comment::find($comment->id))->toBeNull()
        ->and(Comment::withTrashed()->find($comment->id))->not->toBeNull();
});

test('un reporte cerrado se puede reabrir', function () {
    $report = reportOn(makeSpot());
    $report->update(['status' => 'descartado', 'resolution_note' => 'No aplica', 'resolved_at' => now()]);

    $this->actingAs(User::factory()->moderator()->create())->post("/moderacion/reportes/{$report->id}/reabrir");

    expect($report->fresh()->status)->toBe('pendiente')
        ->and($report->fresh()->resolution_note)->toBeNull();
});

// --- Papelera ---

test('la papelera lista solo lo eliminado, con quién lo hizo', function () {
    $moderator = User::factory()->moderator()->create();
    $kept = makeSpot(['name' => 'Sigue publicado']);
    $gone = makeSpot(['name' => 'Eliminado']);
    $this->actingAs($moderator);
    $gone->delete();

    $this->actingAs($moderator)->get('/moderacion/papelera')
        ->assertOk()
        ->assertSee('Eliminado')
        ->assertDontSee('Sigue publicado')
        ->assertSee($moderator->username);
});

test('restaurar desde la papelera queda en el historial', function () {
    $spot = makeSpot();
    $moderator = User::factory()->moderator()->create();
    $this->actingAs($moderator);
    $spot->delete();

    $this->actingAs($moderator)->post("/moderacion/papelera/spot/{$spot->id}/restaurar");

    expect(Spot::find($spot->id))->not->toBeNull()
        ->and(Activity::where('event', 'restored')->where('user_id', $moderator->id)->exists())->toBeTrue();
});

test('no se restaura una zona si su sector sigue en la papelera', function () {
    $spot = makeSpot(['name' => 'Petorca']);
    $zone = makeZone($spot);
    $moderator = User::factory()->moderator()->create();
    $this->actingAs($moderator);
    $zone->delete();
    $spot->delete();

    $this->actingAs($moderator)->post("/moderacion/papelera/zone/{$zone->id}/restaurar");

    expect(Zone::find($zone->id))->toBeNull()
        ->and(session('toasts.0.message'))->toBe('Restaura primero el sector Petorca.');
});

test('un comentario que borró su autor no aparece en la papelera de moderación', function () {
    $spot = makeSpot();
    $author = User::factory()->create();
    $comment = Comment::create(['user_id' => $author->id, 'comment' => 'Me arrepentí', 'commentable_id' => $spot->id, 'commentable_type' => 'spot']);
    $this->actingAs($author);
    $comment->delete();

    $this->actingAs(User::factory()->moderator()->create())->get('/moderacion/papelera?tipo=comment')
        ->assertDontSee('Me arrepentí');
});

// --- Render de las páginas (todas las combinaciones, para atrapar errores de Blade) ---

test('la bandeja y la papelera renderizan con todos los tipos de contenido', function () {
    $author = User::factory()->superuser()->create();
    $spot = makeSpot();
    $zone = makeZone($spot);
    $route = makeRoute($zone);
    $entry = App\Models\Entry::create(['user_id' => $author->id, 'title' => 'Guía', 'image' => 'e.jpg', 'description' => '<p>x</p>']);
    $comment = Comment::create(['user_id' => $author->id, 'comment' => 'Comentario reportado', 'commentable_id' => $spot->id, 'commentable_type' => 'spot']);
    $this->actingAs($author);
    $spot->update(['name' => 'Renombrado']);
    $edit = Activity::where('event', 'updated')->first();

    foreach ([$spot, $zone, $route, $entry, $comment, $edit] as $subject) {
        reportOn($subject);
    }

    $moderator = User::factory()->moderator()->create();
    $this->actingAs($moderator)->get('/moderacion/reportes')
        ->assertOk()
        ->assertSee('Comentario reportado')
        ->assertSee('Revertir este cambio')
        ->assertSee('Entrada del blog');

    // Cerrados (incluye uno cuyo contenido ya está en la papelera)
    $this->actingAs($moderator)->post("/moderacion/reportes/route/{$route->id}/papelera");
    $this->actingAs($moderator)->get('/moderacion/reportes?estado=resuelto')->assertOk()->assertSee('La fisura');
    $this->actingAs($moderator)->get('/moderacion/reportes?estado=descartado')->assertOk();

    $this->actingAs($moderator)->post("/moderacion/reportes/zone/{$zone->id}/papelera");
    $this->actingAs($moderator)->post("/moderacion/reportes/comment/{$comment->id}/papelera");
    foreach (['spot', 'zone', 'route', 'boulder', 'comment'] as $type) {
        $this->actingAs($moderator)->get("/moderacion/papelera?tipo={$type}")->assertOk();
    }
    $this->actingAs($moderator)->get('/moderacion/papelera?tipo=route')->assertSee('La fisura')->assertSee('(en la papelera)');
});

test('en el historial el usuario puede reportar un cambio y moderación revertirlo', function () {
    $spot = makeSpot();
    $this->actingAs(User::factory()->create());
    $spot->update(['name' => 'Vandalizado']);

    $this->actingAs(User::factory()->create())->get("/spots/{$spot->id}/historial")
        ->assertOk()
        ->assertSee('data-report-url', false);

    $this->actingAs(User::factory()->moderator()->create())->get("/spots/{$spot->id}/historial")
        ->assertOk()
        ->assertSee('Revertir este cambio')
        ->assertDontSee('data-report-url', false);
});

test('la página de una entrada muestra el botón de reportar', function () {
    $entry = App\Models\Entry::create(['user_id' => null, 'title' => 'Guía de Petorca', 'image' => 'e.jpg', 'description' => '<p>Texto</p>']);

    $this->actingAs(User::factory()->create())->get("/entry/{$entry->id}")
        ->assertOk()
        ->assertSee('Entrada: Guía de Petorca');
});

test('moderación ve el botón de borrar en comentarios ajenos', function () {
    $spot = makeSpot();
    Comment::create(['user_id' => User::factory()->create()->id, 'comment' => 'Hola', 'commentable_id' => $spot->id, 'commentable_type' => 'spot']);

    $this->actingAs(User::factory()->moderator()->create())->get("/spots/{$spot->id}")
        ->assertOk()
        ->assertSee('data-moderation', false);

    $this->actingAs(User::factory()->create())->get("/spots/{$spot->id}")
        ->assertDontSee('delete-comment-btn', false)
        ->assertSee('Reportar Comentario de', false);
});

test('el comando user:role cambia el rol de un usuario', function () {
    $user = User::factory()->create(['email' => 'ana@example.com']);

    $this->artisan('user:role', ['email' => 'ANA@example.com', 'role' => 'moderador'])
        ->expectsOutput("{$user->username} ahora es Moderador.")
        ->assertSuccessful();
    expect($user->fresh()->isModerator())->toBeTrue();

    $this->artisan('user:role', ['email' => 'ana@example.com', 'role' => 'admin'])->assertFailed();
});

// --- Artículos del blog reportados ---

test('moderación puede eliminar un artículo reportado desde la bandeja y sus reportes se cierran', function () {
    $author = User::factory()->create();
    $entry = App\Models\Entry::create(['user_id' => $author->id, 'title' => 'Ofensivo', 'image' => 'foto.jpg', 'description' => '<p>Texto</p>']);
    Storage::disk('s3')->put(App\Support\ImageUploader::BLOG . 'foto.jpg', 'x');
    reportOn($entry);
    reportOn($entry);
    $moderator = User::factory()->moderator()->create();

    $this->actingAs($moderator)->get(route('moderation.reports'))
        ->assertSee('Eliminar artículo')
        ->assertDontSee(route('blog.edit', $entry->id)); // sin blog.editar-todos no se ofrece editar

    $this->delete(route('moderation.reports.entry.delete', $entry->id))->assertRedirect(route('moderation.reports'));

    expect(App\Models\Entry::find($entry->id))->toBeNull()
        ->and(Report::pending()->count())->toBe(0)
        ->and(Report::where('resolution_note', 'Artículo eliminado')->count())->toBe(2);
    Storage::disk('s3')->assertMissing(App\Support\ImageUploader::BLOG . 'foto.jpg');
});

test('un usuario común no puede eliminar artículos ajenos', function () {
    $entry = App\Models\Entry::create(['user_id' => User::factory()->create()->id, 'title' => 'Ajeno', 'image' => 'x.jpg', 'description' => '<p>x</p>']);

    expect(User::factory()->create()->can('delete', $entry))->toBeFalse();
});

test('un comentario en la papelera conserva su sector aunque el sector también esté en la papelera', function () {
    $spot = makeSpot(['name' => 'Sector borrado']);
    $moderator = User::factory()->moderator()->create();
    $comment = $spot->comments()->create(['user_id' => User::factory()->create()->id, 'comment' => 'Spam']);
    $this->actingAs($moderator);
    $comment->delete();
    $spot->delete();

    $this->get(route('moderation.trash', ['tipo' => 'comment']))
        ->assertSee('en Sector borrado (en la papelera)');
});
