<?php

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Entry;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

// Reportar contenido de la comunidad (ReportController@store) y el botón en las páginas

beforeEach(function () {
    Storage::fake('s3');
    seedClimbingCatalog();
});

function reportPayload(array $overrides = []): array
{
    return array_merge(['reason' => 'Información incorrecta', 'details' => 'El acceso cambió.', 'subject' => 'Sector: Sector de prueba'], $overrides);
}

test('un invitado que intenta reportar va a iniciar sesión', function () {
    $spot = makeSpot();

    $this->post("/reportes/spot/{$spot->id}", reportPayload())->assertRedirect('/login');
    expect(Report::count())->toBe(0);
});

test('un usuario sin correo verificado es enviado a verificar', function () {
    $spot = makeSpot();

    $this->actingAs(User::factory()->unverified()->create())
        ->post("/reportes/spot/{$spot->id}", reportPayload())
        ->assertRedirect(route('verification.notice'));
    expect(Report::count())->toBe(0);
});

test('un usuario verificado reporta un sector', function () {
    $spot = makeSpot();
    $user = User::factory()->create();

    $this->actingAs($user)->from("/spots/{$spot->id}")
        ->post("/reportes/spot/{$spot->id}", reportPayload())
        ->assertRedirect("/spots/{$spot->id}");

    $report = Report::first();
    expect($report->user_id)->toBe($user->id)
        ->and($report->reportable_type)->toBe('spot')
        ->and($report->reportable_id)->toBe($spot->id)
        ->and($report->reason)->toBe('Información incorrecta')
        ->and($report->status)->toBe('pendiente');
});

test('no se duplica un reporte pendiente del mismo usuario', function () {
    $spot = makeSpot();
    $user = User::factory()->create();

    $this->actingAs($user)->post("/reportes/spot/{$spot->id}", reportPayload());
    $this->actingAs($user)->post("/reportes/spot/{$spot->id}", reportPayload(['reason' => 'Vandalismo']));

    expect(Report::count())->toBe(1);
});

test('con "Otro" los detalles son obligatorios y el diálogo se reabre con el error', function () {
    $spot = makeSpot();

    $this->actingAs(User::factory()->create())->from("/spots/{$spot->id}")
        ->post("/reportes/spot/{$spot->id}", reportPayload(['reason' => 'Otro', 'details' => '']))
        ->assertRedirect("/spots/{$spot->id}")
        ->assertSessionHasErrors('details', null, 'report')
        ->assertSessionHas('report_dialog.url', url("/reportes/spot/{$spot->id}"))
        ->assertSessionHas('report_dialog.subject', 'Sector: Sector de prueba');

    expect(Report::count())->toBe(0);
});

test('un motivo que no está en la lista no se acepta', function () {
    $spot = makeSpot();

    $this->actingAs(User::factory()->create())
        ->post("/reportes/spot/{$spot->id}", reportPayload(['reason' => 'Me cae mal']))
        ->assertSessionHasErrors('reason', null, 'report');
});

test('un tipo que no es reportable da 404', function () {
    $this->actingAs(User::factory()->create())
        ->post('/reportes/user/1', reportPayload())
        ->assertNotFound();
});

test('lo que está en la papelera no se puede reportar', function () {
    $spot = makeSpot();
    $spot->delete();

    $this->actingAs(User::factory()->create())
        ->post("/reportes/spot/{$spot->id}", reportPayload())
        ->assertNotFound();
});

test('moderación no reporta: actúa directo', function () {
    $spot = makeSpot();

    $this->actingAs(User::factory()->moderator()->create())
        ->post("/reportes/spot/{$spot->id}", reportPayload())
        ->assertForbidden();
});

test('se pueden reportar una entrada del blog, un comentario y un cambio del historial', function () {
    $user = User::factory()->create();
    $author = User::factory()->superuser()->create();
    $entry = Entry::create(['user_id' => $author->id, 'title' => 'Guía de Petorca', 'image' => 'e.jpg', 'description' => '<p>Texto</p>']);
    $spot = makeSpot();
    $comment = Comment::create(['user_id' => $author->id, 'comment' => 'Hola', 'commentable_id' => $spot->id, 'commentable_type' => 'spot']);
    $this->actingAs($author);
    $spot->update(['name' => 'Vandalizado']);
    $edit = Activity::where('event', 'updated')->first();

    $this->actingAs($user)->post("/reportes/entry/{$entry->id}", reportPayload());
    $this->actingAs($user)->post("/reportes/comment/{$comment->id}", reportPayload(['reason' => 'Contenido inapropiado']));
    $this->actingAs($user)->post("/reportes/activity/{$edit->id}", reportPayload(['reason' => 'Vandalismo']));

    expect(Report::pluck('reportable_type')->sort()->values()->all())->toBe(['activity', 'comment', 'entry']);
});

test('el límite de reportes es de 10 por hora', function () {
    $user = User::factory()->create();
    $spots = collect(range(1, 11))->map(fn ($i) => makeSpot(['name' => "Sector {$i}"]));

    foreach ($spots->take(10) as $spot) {
        $this->actingAs($user)->post("/reportes/spot/{$spot->id}", reportPayload())->assertRedirect();
    }

    $this->actingAs($user)->post("/reportes/spot/{$spots->last()->id}", reportPayload())->assertStatus(429);
    expect(Report::count())->toBe(10);
});

// --- Botón en las páginas ---

test('el botón de reportar cambia según quién mira', function () {
    $spot = makeSpot();
    $user = User::factory()->create();

    // Invitado: lleva a iniciar sesión
    $this->get("/spots/{$spot->id}")->assertOk()->assertSee('Inicia sesión para reportar un problema');

    // Verificado: abre el diálogo
    $this->actingAs($user)->get("/spots/{$spot->id}")
        ->assertSee('data-report-url="' . route('reports.store', ['type' => 'spot', 'id' => $spot->id]) . '"', false)
        ->assertSee('Reportar problema');

    // Ya reportado: deshabilitado
    $this->actingAs($user)->post("/reportes/spot/{$spot->id}", reportPayload());
    $this->actingAs($user)->get("/spots/{$spot->id}")->assertSee('Ya lo reportaste');

    // Moderación: no lo ve, ve Eliminar
    $this->actingAs(User::factory()->moderator()->create())->get("/spots/{$spot->id}")
        ->assertDontSee('data-report-url', false)
        ->assertSee('Eliminar sector');
});

test('cada vía de la zona tiene su botón de reportar aunque el usuario no pueda editar', function () {
    $spot = makeSpot();
    $zone = makeZone($spot);
    $route = makeRoute($zone);

    $this->actingAs(User::factory()->unverified()->create())
        ->get("/spots/{$spot->id}/zone/{$zone->id}")
        ->assertOk()
        ->assertSee('Reportar Vía: La fisura', false)
        ->assertDontSee('Editar La fisura');
});
