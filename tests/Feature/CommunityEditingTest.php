<?php

use App\Models\Activity;
use App\Models\ClimbingRoute;
use App\Models\Spot;
use App\Models\User;
use App\Models\Zone;
use App\Support\HtmlSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Edición comunitaria de sectores, zonas y vías + auditoría (activity_log)

beforeEach(function () {
    Storage::fake('s3'); // nunca subir a R2 en los tests
    seedClimbingCatalog();
});

function spotPayload(array $overrides = []): array
{
    return ['spot' => array_merge([
        'name' => 'Sector nuevo',
        'climbing_type_id' => 1,
        'image' => UploadedFile::fake()->image('sector.jpg', 1200, 900),
        'description' => '<p>Descripción suficientemente larga para pasar la validación.</p>',
        'region' => 'Metropolitana',
        'latitude' => -33.45,
        'longitude' => -70.66,
        'bus' => '1',
    ], $overrides)];
}

// --- Permisos ---

test('invitados no pueden ver el formulario de nuevo sector', function () {
    $this->get('/spots/nuevo')->assertRedirect('/login');
});

test('usuarios sin correo verificado son enviados a verificar', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get('/spots/nuevo')->assertRedirect(route('verification.notice'));
    $this->actingAs($user)->post('/spots/nuevo', spotPayload())->assertRedirect(route('verification.notice'));
    expect(Spot::count())->toBe(0);
});

test('usuarios verificados crean un sector y queda registrado quién lo hizo', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/spots/nuevo', spotPayload());

    $spot = Spot::first();
    $response->assertRedirect(route('public.spot', $spot->id));
    expect($spot->name)->toBe('Sector nuevo')
        ->and($spot->user_id)->toBe($user->id)
        ->and((int) $spot->bus)->toBe(1);
    Storage::disk('s3')->assertExists('images/spots/' . $spot->image);

    $activity = Activity::first();
    expect($activity->event)->toBe('created')
        ->and($activity->user_id)->toBe($user->id)
        ->and($activity->subject_type)->toBe('spot')
        ->and($activity->spot_id)->toBe($spot->id)
        ->and($activity->changeSet()['name'])->toBe([null, 'Sector nuevo']);
});

test('editar registra solo los campos que cambiaron, con antes y después', function () {
    $spot = makeSpot();
    $user = User::factory()->create();

    $this->actingAs($user)->put("/spots/{$spot->id}/editar", ['spot' => [
        'name' => 'Sector renombrado',
        'climbing_type_id' => 1,
        'description' => $spot->description,
        'region' => 'Valparaíso',
        'latitude' => -33.1,
        'longitude' => -71.5,
    ]])->assertRedirect(route('public.spot', $spot->id));

    $activity = Activity::where('event', 'updated')->first();
    expect($activity->user_id)->toBe($user->id)
        ->and($activity->changeSet())->toHaveKey('name')
        ->and($activity->changeSet()['name'])->toBe(['Sector de prueba', 'Sector renombrado'])
        ->and($activity->changeSet())->not->toHaveKey('description');
});

test('solo moderación puede enviar un sector a la papelera', function () {
    $spot = makeSpot();

    $this->actingAs(User::factory()->create())->delete("/spots/{$spot->id}")->assertForbidden();
    expect(Spot::count())->toBe(1);

    $this->actingAs(User::factory()->superuser()->create())->delete("/spots/{$spot->id}")->assertRedirect(route('public.spots'));
    expect(Spot::count())->toBe(0)
        ->and(Spot::withTrashed()->count())->toBe(1)
        ->and(Activity::where('event', 'deleted')->exists())->toBeTrue();
});

// --- Zonas y vías ---

test('verificados agregan zonas y vías; la vía queda auditada en el historial del sector', function () {
    $spot = makeSpot();
    $user = User::factory()->create();

    // La foto de una zona nueva es la primera foto de su topo: se pasa directo al editor a dibujar
    $response = $this->actingAs($user)->post("/spots/{$spot->id}/zonas/nueva", ['zone' => [
        'name' => 'Muro norte',
        'image' => UploadedFile::fake()->image('zona.jpg', 1600, 1200),
    ]]);
    $zone = Zone::first();
    $topo = $zone->topos()->first();
    expect($zone->spot_id)->toBe($spot->id)
        ->and($zone->image)->toBeNull()
        ->and([$topo->width, $topo->height, $topo->position])->toBe([1600, 1200, 0]);
    $response->assertRedirect("/spots/{$spot->id}/zone/{$zone->id}/topos/{$topo->id}/editar?nueva=1");

    $this->actingAs($user)->post("/spots/{$spot->id}/zone/{$zone->id}/vias/nueva", ['climb' => [
        'line' => 3,
        'name' => 'La fisura',
        'grade_id' => gradeId('YDS', '5.10a'),
    ]])->assertRedirect(route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]));

    $route = ClimbingRoute::first();
    expect($route->name)->toBe('La fisura')->and($route->zone_id)->toBe($zone->id);

    $log = Activity::where('subject_type', 'route')->first();
    expect($log->spot_id)->toBe($spot->id)->and($log->user_id)->toBe($user->id);

    $this->get("/spots/{$spot->id}/historial")
        ->assertOk()
        ->assertSee('La fisura')
        ->assertSee('Muro norte');
});

test('una zona de otro sector da 404 en sus rutas de edición', function () {
    $spotA = makeSpot(['name' => 'A']);
    $spotB = makeSpot(['name' => 'B']);
    $zone = Zone::create(['spot_id' => $spotB->id, 'name' => 'Zona B', 'image' => 'z.jpg']);

    $this->actingAs(User::factory()->create())
        ->get("/spots/{$spotA->id}/zone/{$zone->id}/editar")
        ->assertNotFound();
});

// --- Revertir y restaurar ---

test('un superusuario revierte una edición y queda registrado como reverted', function () {
    $spot = makeSpot();
    $this->actingAs(User::factory()->create());
    $spot->update(['name' => 'Vandalizado']);
    $edit = Activity::where('event', 'updated')->first();

    $this->actingAs(User::factory()->create())->post("/actividad/{$edit->id}/revertir")->assertForbidden();

    $this->actingAs(User::factory()->superuser()->create())->post("/actividad/{$edit->id}/revertir");

    expect($spot->fresh()->name)->toBe('Sector de prueba')
        ->and(Activity::where('event', 'reverted')->exists())->toBeTrue();
});

test('un superusuario restaura un sector de la papelera desde el historial', function () {
    $spot = makeSpot();
    $admin = User::factory()->superuser()->create();
    $this->actingAs($admin)->delete("/spots/{$spot->id}");
    $deleted = Activity::where('event', 'deleted')->first();

    $this->actingAs($admin)->post("/actividad/{$deleted->id}/revertir");

    expect(Spot::find($spot->id))->not->toBeNull();
});

test('una reversión por error se deshace y el cambio vuelve a aplicarse', function () {
    $spot = makeSpot();
    $this->actingAs(User::factory()->create());
    $spot->update(['name' => 'Nombre corregido']);
    $edit = Activity::where('event', 'updated')->first();
    $mod = User::factory()->moderator()->create();

    $this->actingAs($mod)->post("/actividad/{$edit->id}/revertir");
    expect($spot->fresh()->name)->toBe('Sector de prueba');

    // El historial ofrece deshacer la reversión, con diálogo de confirmación
    $this->actingAs($mod)->get("/spots/{$spot->id}/historial")
        ->assertSee('Deshacer reversión')
        ->assertSee('¿Deshacer esta reversión?')
        ->assertSee('data-confirm-dialog', false);

    $reverted = Activity::where('event', 'reverted')->latest('id')->first();
    $this->actingAs($mod)->post("/actividad/{$reverted->id}/revertir");

    expect($spot->fresh()->name)->toBe('Nombre corregido')
        ->and(Activity::where('event', 'reverted')->count())->toBe(2);
});

test('una restauración por error se deshace y vuelve a la papelera', function () {
    $spot = makeSpot();
    $admin = User::factory()->superuser()->create();
    $this->actingAs($admin)->delete("/spots/{$spot->id}");
    $this->actingAs($admin)->post('/actividad/' . Activity::where('event', 'deleted')->value('id') . '/revertir');
    expect(Spot::find($spot->id))->not->toBeNull();

    $restore = Activity::where('event', 'reverted')->first();
    expect($restore->isRestoreRevert())->toBeTrue();
    $this->actingAs($admin)->post("/actividad/{$restore->id}/revertir");

    expect(Spot::find($spot->id))->toBeNull()
        // Queda como "deleted" normal: se puede restaurar otra vez
        ->and(Activity::where('event', 'deleted')->latest('id')->first()->isRevertible())->toBeTrue()
        // y la restauración ya no se puede deshacer de nuevo (el sector está en la papelera)
        ->and($restore->fresh()->isRevertible())->toBeFalse();
});

test('revertir una edición vieja no pisa los campos que alguien cambió después', function () {
    $spot = makeSpot();
    $ana = User::factory()->create();
    $luis = User::factory()->create();
    $mod = User::factory()->moderator()->create();

    $this->actingAs($ana);
    $spot->update(['name' => 'Petorka', 'region' => 'Coquimbo']);
    $anaEdit = Activity::where('event', 'updated')->latest('id')->first();
    $this->actingAs($luis);
    $spot->update(['name' => 'Petorca Norte']);

    $plan = $anaEdit->fresh()->revertPlan();
    expect(array_keys($plan['fields']))->toBe(['region'])
        ->and(array_keys($plan['conflicts']))->toBe(['name'])
        ->and($plan['conflicts']['name']['by']->user_id)->toBe($luis->id);

    // El diálogo explica qué no se toca y quién lo cambió
    $this->actingAs($mod)->get("/spots/{$spot->id}/historial")
        ->assertSee('No se tocan: se editaron después')
        ->assertSee('lo cambió ' . $luis->username, false);

    $this->actingAs($mod)->post("/actividad/{$anaEdit->id}/revertir");

    expect($spot->fresh()->name)->toBe('Petorca Norte')
        ->and($spot->fresh()->region)->toBe('Valparaíso');
});

test('se pueden revertir solo algunos campos de una edición', function () {
    $spot = makeSpot();
    $this->actingAs(User::factory()->create());
    $spot->update(['name' => 'Otro nombre', 'region' => 'Coquimbo']);
    $edit = Activity::where('event', 'updated')->first();

    $this->actingAs(User::factory()->moderator()->create())
        ->post("/actividad/{$edit->id}/revertir", ['fields' => ['region']]);

    expect($spot->fresh()->region)->toBe('Valparaíso')
        ->and($spot->fresh()->name)->toBe('Otro nombre')
        // Sigue pendiente el nombre: la misma entrada se puede revertir de nuevo
        ->and($edit->fresh()->isRevertible())->toBeTrue()
        ->and(array_keys($edit->fresh()->revertPlan()['fields']))->toBe(['name']);
});

test('moderación revierte en bloque los aportes de un usuario sin tocar ediciones posteriores de otros', function () {
    $spotA = makeSpot(['name' => 'A']);
    $spotB = makeSpot(['name' => 'B']);
    $vandal = User::factory()->create();
    $other = User::factory()->create();
    $mod = User::factory()->moderator()->create();

    $this->actingAs($vandal);
    $spotA->update(['name' => 'Basura 1']);
    $spotA->update(['name' => 'Basura 2', 'region' => 'X']);
    $spotB->update(['name' => 'Basura B']);
    $junk = makeZone($spotA, ['name' => 'Zona basura']);
    $this->actingAs($other);
    $spotA->update(['region' => 'Región buena']);

    $this->actingAs(User::factory()->create())->post("/profile/{$vandal->id}/aportes/revertir")->assertForbidden();

    $this->actingAs($mod)->get("/profile/{$vandal->id}/aportes")->assertSee('Revertir aportes de ' . $vandal->username);

    // Solo el sector A, y también lo que creó
    $this->actingAs($mod)->post("/profile/{$vandal->id}/aportes/revertir", ['spot_id' => $spotA->id, 'trash_created' => 1]);

    expect($spotA->fresh()->name)->toBe('A')
        ->and($spotA->fresh()->region)->toBe('Región buena')
        ->and($spotB->fresh()->name)->toBe('Basura B')
        ->and(App\Models\Zone::find($junk->id))->toBeNull();
});

// --- Contenido ---

test('las descripciones se sanean al guardar', function () {
    $spot = makeSpot(['description' => '<p onclick="x()">Hola</p><script>alert(1)</script><a href="javascript:alert(1)">mal</a>']);

    expect($spot->description)
        ->not->toContain('<script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:')
        ->toContain('<p>Hola</p>');
});

test('el saneador conserva el formato de Quill y los enlaces seguros', function () {
    $html = HtmlSanitizer::clean('<h2>Acceso</h2><p class="ql-align-center otra">Tomar el <a href="https://maps.google.com">camino</a></p><img src=x onerror=alert(1)>');

    expect($html)->toBe('<h2>Acceso</h2><p class="ql-align-center">Tomar el <a href="https://maps.google.com" target="_blank" rel="noopener nofollow">camino</a></p>');
});

test('guardar un acceso sin cambios (0 en la base, false del formulario) no queda en el historial', function () {
    $spot = makeSpot(['bike' => 0]);
    $user = User::factory()->create();

    $this->actingAs($user)->put("/spots/{$spot->id}/editar", ['spot' => [
        'name' => 'Otro nombre',
        'climbing_type_id' => 1,
        'description' => $spot->description,
        'region' => 'Valparaíso',
        'latitude' => '-33.10000000',
        'longitude' => '-71.50000000',
        // sin "bike": el checkbox desmarcado no se envía → false
    ]]);

    $changes = Activity::where('event', 'updated')->first()->changeSet();
    expect(array_keys($changes))->toBe(['name']);
});

test('el saneador quita los elementos de interfaz de Quill', function () {
    expect(HtmlSanitizer::clean('<ol><li><span class="ql-ui" contenteditable="false"></span>Uno</li></ol>'))
        ->toBe('<ol><li>Uno</li></ol>');
});

test('la migración sanea el HTML guardado antes de los mutators', function () {
    $spot = makeSpot();
    $zone = makeZone($spot);
    // Escritura directa: así quedaban las filas viejas, sin pasar por HtmlSanitizer
    DB::table('spots')->where('id', $spot->id)->update(['description' => '<p>Roca buena</p><script>alert(1)</script>']);
    DB::table('zones')->where('id', $zone->id)->update(['details' => '<p onclick="alert(1)">Muro</p>']);

    (require database_path('migrations/2026_11_16_000000_sanitize_existing_rich_text.php'))->up();

    expect(DB::table('spots')->where('id', $spot->id)->value('description'))->toBe('<p>Roca buena</p>')
        ->and(DB::table('zones')->where('id', $zone->id)->value('details'))->toBe('<p>Muro</p>');
});
