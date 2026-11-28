<?php

use App\Models\Activity;
use App\Models\Spot;
use App\Models\Topo;
use App\Models\TopoLine;
use App\Models\User;
use App\Models\Zone;
use App\Support\ImageUploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Topo interactivo: fotos limpias por zona y líneas de vías como datos (ADR-006)

beforeEach(function () {
    Storage::fake('s3'); // nunca subir a R2 en los tests
    seedClimbingCatalog();
});

function makeTopo(Zone $zone, array $attributes = []): Topo
{
    return Topo::create(array_merge(['zone_id' => $zone->id, 'image' => 't.jpg', 'width' => 2000, 'height' => 1500], $attributes));
}

function makeLine(Topo $topo, $climb, array $attributes = []): TopoLine
{
    return TopoLine::create(array_merge([
        'topo_id' => $topo->id,
        'climbable_type' => $climb->getMorphClass(),
        'climbable_id' => $climb->id,
        'points' => [[0.2, 0.9], [0.25, 0.5], [0.2, 0.1]],
        'markers' => ['start' => null, 'end' => 'anchor'],
    ], $attributes));
}

// --- Imágenes ---

test('la foto de topo no se recorta: se reduce al lado máximo y guarda su tamaño', function () {
    $stored = ImageUploader::storeTopo(UploadedFile::fake()->image('pared.jpg', 4800, 2400));

    expect($stored['width'])->toBe(2400)
        ->and($stored['height'])->toBe(1200)
        ->and($stored['image'])->toEndWith('.webp')
        ->and($stored['image_sm'])->toEndWith('-sm.webp')
        ->and($stored['image_thumb'])->toEndWith('-thumb.webp');
    Storage::disk('s3')->assertExists(ImageUploader::TOPOS.$stored['image_thumb']);
    Storage::disk('s3')->assertExists(ImageUploader::TOPOS.$stored['image']);
    Storage::disk('s3')->assertExists(ImageUploader::TOPOS.$stored['image_sm']);
});

test('una foto chica no se agranda', function () {
    $stored = ImageUploader::storeTopo(UploadedFile::fake()->image('pared.jpg', 1200, 900));

    expect([$stored['width'], $stored['height']])->toBe([1200, 900])
        ->and($stored['image_sm'])->toBeNull(); // ya es liviana: no se guarda otra versión
});

test('la zona sirve la versión liviana en el teléfono con srcset y muestra la leyenda de colores', function () {
    $zone = makeZone(makeSpot());
    $topo = makeTopo($zone, ['image' => 'grande.jpg', 'image_sm' => 'grande-sm.jpg', 'width' => 2400, 'height' => 1600]);
    makeLine($topo, makeRoute($zone, ['grade_id' => gradeId('YDS', '5.12a')]));
    makeLine($topo, makeRoute($zone, ['name' => 'Proyecto', 'line' => 2, 'grade_id' => null]));

    $this->get("/spots/{$zone->spot_id}/zone/{$zone->id}")
        ->assertSee('grande-sm.jpg 1200w', false)
        ->assertSee('grande.jpg 2400w', false)
        ->assertSee('fetchpriority="high"', false)
        ->assertSee('Color de línea según dificultad')
        ->assertSeeInOrder(['Difícil', 'Sin grado'])
        ->assertSee('topo-legend-item is-hard', false)
        ->assertDontSee('topo-legend-item is-elite', false);
});

test('el comando crea la versión liviana de las fotos que no la tienen, sin tocar el historial', function () {
    $zone = makeZone(makeSpot());
    $stored = ImageUploader::storeTopo(UploadedFile::fake()->image('pared.jpg', 3000, 2000));
    $topo = makeTopo($zone, ['image' => $stored['image'], 'width' => 2400, 'height' => 1600]);
    $activities = Activity::count();

    $this->artisan('topos:small-images')->assertSuccessful();

    expect($topo->fresh()->image_sm)->toEndWith('-sm.webp')
        ->and($topo->fresh()->image_thumb)->toEndWith('-thumb.webp')
        ->and(Activity::count())->toBe($activities);
    Storage::disk('s3')->assertExists(ImageUploader::TOPOS.$topo->fresh()->image_sm);
});

// --- Vista pública ---

test('la zona sin topo muestra su foto de siempre', function () {
    $zone = makeZone(makeSpot());

    $this->get("/spots/{$zone->spot_id}/zone/{$zone->id}")
        ->assertOk()
        ->assertSee('detail-photo', false)
        ->assertDontSee('data-topo', false);
});

test('la zona con topo dibuja cada línea con su número, color de banda y enlace a la vía', function () {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone, ['name' => 'Foothook', 'line' => 7, 'grade_id' => gradeId('YDS', '5.12a')]);
    $topo = makeTopo($zone, ['caption' => 'Pared izquierda']);
    makeLine($topo, $route);

    $this->get("/spots/{$zone->spot_id}/zone/{$zone->id}")
        ->assertOk()
        ->assertSee('id="topo-'.$topo->id.'"', false)
        ->assertSee('viewBox="0 0 2000 1500"', false)
        ->assertSee('topo-line is-hard', false)
        ->assertSee('href="#via-'.$route->id.'"', false)
        ->assertSee('7. Foothook', false)
        ->assertSee('Pared izquierda')
        ->assertSee('id="via-'.$route->id.'"', false)
        ->assertSee('t.jpg 2000w', false) // sin versión liviana: solo la original
        ->assertDontSee('class="detail-photo"', false);
});

test('la línea de una vía en la papelera no se dibuja y vuelve al restaurarla', function () {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone);
    makeLine(makeTopo($zone), $route);
    $url = "/spots/{$zone->spot_id}/zone/{$zone->id}";

    $route->delete();
    $this->get($url)->assertDontSee('data-climb-id="'.$route->id.'"', false);

    $route->restore();
    $this->get($url)->assertSee('data-climb-id="'.$route->id.'"', false);
});

test('las fotos del topo salen en su orden', function () {
    $zone = makeZone(makeSpot());
    $second = makeTopo($zone, ['position' => 1, 'caption' => 'Segunda']);
    $first = makeTopo($zone, ['position' => 0, 'caption' => 'Primera']);

    $this->get("/spots/{$zone->spot_id}/zone/{$zone->id}")->assertSeeInOrder(['Primera', 'Segunda']);
});

// --- Historial ---

test('cada línea queda en el historial del sector con su vía', function () {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone, ['name' => 'Foothook']);
    $this->actingAs(User::factory()->create());

    $line = makeLine(makeTopo($zone), $route);

    $activity = Activity::where('subject_type', 'topo_line')->where('subject_id', $line->id)->first();
    expect($activity->event)->toBe('created')
        ->and($activity->spot_id)->toBe($zone->spot_id)
        ->and($activity->subjectDescription())->toBe('la línea de Foothook');
});

test('revertir una edición del trazado devuelve los puntos anteriores (sin doble codificación)', function () {
    $zone = makeZone(makeSpot());
    $line = makeLine(makeTopo($zone), makeRoute($zone));
    $before = $line->points;

    $this->actingAs(User::factory()->create());
    $line->update(['points' => [[0.5, 0.9], [0.5, 0.1]]]);
    $edit = Activity::where('subject_type', 'topo_line')->where('event', 'updated')->latest('id')->first();
    expect($edit->isRevertible())->toBeTrue();

    $this->actingAs(User::factory()->superuser()->create())->post("/actividad/{$edit->id}/revertir");

    expect($line->fresh()->points)->toBe($before);
});

test('revertir el borrado de una línea la restaura', function () {
    $zone = makeZone(makeSpot());
    $line = makeLine(makeTopo($zone), makeRoute($zone));

    $this->actingAs(User::factory()->create());
    $line->delete();
    $deleted = Activity::where('subject_type', 'topo_line')->where('event', 'deleted')->first();

    $this->actingAs(User::factory()->superuser()->create())->post("/actividad/{$deleted->id}/revertir");

    expect($line->fresh()->trashed())->toBeFalse();
});

test('el historial del sector muestra los cambios del topo', function () {
    $zone = makeZone(makeSpot());
    $this->actingAs(User::factory()->create());
    makeLine(makeTopo($zone, ['caption' => 'Pared sur']), makeRoute($zone, ['name' => 'Foothook']));

    $this->get("/spots/{$zone->spot_id}/historial")
        ->assertOk()
        ->assertSee('la foto del topo Pared sur')
        ->assertSee('la línea de Foothook');
});

// --- Fotos del topo (subir, editar, papelera) ---

function topoUrl(Zone $zone, string $suffix = ''): string
{
    return "/spots/{$zone->spot_id}/zone/{$zone->id}/topos{$suffix}";
}

test('invitados y usuarios sin verificar no pueden subir fotos de topo', function () {
    $zone = makeZone(makeSpot());

    $this->get(topoUrl($zone, '/nuevo'))->assertRedirect('/login');
    $this->actingAs(User::factory()->unverified()->create())
        ->post(topoUrl($zone), ['topo' => ['image' => UploadedFile::fake()->image('p.jpg', 1600, 1200)]])
        ->assertRedirect(route('verification.notice'));

    expect(Topo::count())->toBe(0);
});

test('un usuario verificado sube una foto y queda en el editor', function () {
    $zone = makeZone(makeSpot());
    makeTopo($zone, ['position' => 0]);
    $this->actingAs(User::factory()->create());

    $this->get(topoUrl($zone, '/nuevo'))->assertOk()->assertSee('Agregar foto de topo');

    $response = $this->post(topoUrl($zone), ['topo' => [
        'image' => UploadedFile::fake()->image('pared.jpg', 3000, 2000),
        'caption' => 'Pared derecha',
    ]]);

    $topo = Topo::latest('id')->first();
    $response->assertRedirect(topoUrl($zone, "/{$topo->id}/editar"));
    expect([$topo->width, $topo->height, $topo->caption, $topo->position])->toBe([2400, 1600, 'Pared derecha', 1]);
});

test('la foto de topo debe tener al menos 1000 px de ancho', function () {
    $zone = makeZone(makeSpot());

    $this->actingAs(User::factory()->create())
        ->post(topoUrl($zone), ['topo' => ['image' => UploadedFile::fake()->image('chica.jpg', 800, 600)]])
        ->assertSessionHasErrors('topo.image');
});

test('el editor carga las vías de la zona y las líneas guardadas', function () {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone, ['name' => 'Foothook']);
    $topo = makeTopo($zone);
    makeLine($topo, $route);

    $this->actingAs(User::factory()->create())
        ->get(topoUrl($zone, "/{$topo->id}/editar?via={$route->id}"))
        ->assertOk()
        ->assertSee('id="topo-editor-data"', false)
        ->assertSee('Foothook')
        ->assertSee('"selected":'.$route->id, false)
        ->assertSee($topo->linesVersion());
});

test('un topo de otra zona da 404 en el editor', function () {
    $spot = makeSpot();
    $zone = makeZone($spot);
    $other = makeTopo(makeZone($spot, ['name' => 'Otra']));

    $this->actingAs(User::factory()->create())->get(topoUrl($zone, "/{$other->id}/editar"))->assertNotFound();
});

test('cambiar la descripción de una foto vuelve a «Editar zona»', function () {
    $zone = makeZone(makeSpot());
    $topo = makeTopo($zone);

    $this->actingAs(User::factory()->create())
        ->put(topoUrl($zone, "/{$topo->id}"), ['topo' => ['caption' => 'Bloque grande']])
        ->assertRedirect("/spots/{$zone->spot_id}/zone/{$zone->id}/editar#fotos");

    expect($topo->fresh()->caption)->toBe('Bloque grande');
});

test('subir y bajar fotos cambia el orden, también con posiciones repetidas', function () {
    $zone = makeZone(makeSpot());
    [$a, $b, $c] = [makeTopo($zone, ['caption' => 'A']), makeTopo($zone, ['caption' => 'B']), makeTopo($zone, ['caption' => 'C'])];
    $this->actingAs(User::factory()->create());

    $this->patch(topoUrl($zone, "/{$c->id}/orden"), ['direction' => 'up'])->assertRedirect("/spots/{$zone->spot_id}/zone/{$zone->id}/editar#fotos");
    expect($zone->topos()->pluck('caption')->all())->toBe(['A', 'C', 'B']);

    $this->patch(topoUrl($zone, "/{$a->id}/orden"), ['direction' => 'down']);
    expect($zone->topos()->pluck('caption')->all())->toBe(['C', 'A', 'B']);

    // La primera no sube más
    $this->patch(topoUrl($zone, "/{$c->id}/orden"), ['direction' => 'up']);
    expect($zone->topos()->pluck('caption')->all())->toBe(['C', 'A', 'B']);
});

test('un usuario verificado envía una foto del topo a la papelera y moderación la restaura desde el historial', function () {
    $zone = makeZone(makeSpot());
    $topo = makeTopo($zone);

    $this->delete(topoUrl($zone, "/{$topo->id}"))->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->delete(topoUrl($zone, "/{$topo->id}"))
        ->assertRedirect("/spots/{$zone->spot_id}/zone/{$zone->id}/editar#fotos");
    expect($topo->fresh()->trashed())->toBeTrue();

    $deleted = Activity::where('subject_type', 'topo')->where('event', 'deleted')->first();
    $this->actingAs(User::factory()->moderator()->create())->post("/actividad/{$deleted->id}/revertir");
    expect($topo->fresh()->trashed())->toBeFalse();
});

test('la zona solo enlaza a la gestión de fotos: «Editar líneas» y «Fotos del topo», sin borrar ni subir aquí', function () {
    $zone = makeZone(makeSpot());
    $url = "/spots/{$zone->spot_id}/zone/{$zone->id}";

    $this->get($url)->assertDontSee('Crear topo con líneas');
    $this->actingAs(User::factory()->create())->get($url)->assertSee('Crear topo con líneas');

    makeTopo($zone);
    $this->get($url)
        ->assertSee('Editar líneas')
        ->assertSee("{$url}/editar#fotos", false)
        ->assertSee('Fotos del topo')
        ->assertDontSee('Eliminar foto')
        ->assertDontSee('Agregar otra foto al topo');

    auth()->logout();
    $this->get($url)->assertDontSee('Editar líneas')->assertDontSee('Fotos del topo');
});

test('con topo, «Agregar vía» abre el editor con el formulario de vía nueva', function () {
    $zone = makeZone(makeSpot());
    $this->actingAs(User::factory()->create());
    $url = "/spots/{$zone->spot_id}/zone/{$zone->id}";

    // Sin topo: el formulario de siempre
    $this->get($url)->assertSee("{$url}/vias/nueva", false);

    $topo = makeTopo($zone);
    $this->get($url)->assertSee(topoUrl($zone, "/{$topo->id}/editar?nueva=1"), false);
    $this->get(topoUrl($zone, "/{$topo->id}/editar?nueva=1"))->assertSee('"openNew":true', false);
});

// --- Guardar las líneas (editor) ---

function syncLines(Zone $zone, Topo $topo, array $lines, ?string $version = null)
{
    return test()->putJson(topoUrl($zone, "/{$topo->id}/lineas"), [
        'version' => $version ?? $topo->linesVersion(),
        'lines' => $lines,
    ]);
}

function linePayload($climb, array $overrides = []): array
{
    return array_merge([
        'climb_id' => $climb->id,
        'points' => [[0.2, 0.9], [0.21, 0.5], [0.2, 0.1]],
        'markers' => ['start' => 'foot', 'end' => 'anchor'],
        'label' => null,
        'branch_of' => null,
    ], $overrides);
}

test('guardar crea las líneas nuevas normalizadas y devuelve la versión nueva', function () {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone);
    $topo = makeTopo($zone);
    $this->actingAs(User::factory()->create());

    $response = syncLines($zone, $topo, [linePayload($route, [
        'points' => [[0.123456, 0.9], [0.2, 0.5, true], [0.2, 0.1, false]],
    ])]);

    $response->assertOk()->assertJson(['version' => $topo->linesVersion(), 'saved' => 1]);
    $line = $topo->lines()->first();
    expect($line->points)->toBe([[0.1235, 0.9], [0.2, 0.5, 1], [0.2, 0.1]])
        ->and($line->markers)->toBe(['start' => 'foot', 'end' => 'anchor']);
});

test('guardar solo registra en el historial las líneas que cambiaron y quita las que faltan', function () {
    $zone = makeZone(makeSpot());
    [$a, $b, $c] = [makeRoute($zone, ['name' => 'A']), makeRoute($zone, ['name' => 'B', 'line' => 2]), makeRoute($zone, ['name' => 'C', 'line' => 3])];
    $topo = makeTopo($zone);
    $this->actingAs(User::factory()->create());
    syncLines($zone, $topo, [linePayload($a), linePayload($b), linePayload($c)])->assertOk();
    $before = Activity::where('subject_type', 'topo_line')->count();

    // A igual, B con otro trazado, C quitada
    syncLines($zone, $topo, [linePayload($a), linePayload($b, ['points' => [[0.5, 0.9], [0.5, 0.1]]])])->assertOk();

    $events = Activity::where('subject_type', 'topo_line')->where('id', '>', 0)->orderBy('id')->get()->slice($before);
    expect($events->pluck('event')->all())->toBe(['updated', 'deleted'])
        ->and($topo->lines()->count())->toBe(2)
        ->and(TopoLine::onlyTrashed()->first()->climbable_id)->toBe($c->id);

    // Volver a dibujarla la restaura en vez de crear otra
    syncLines($zone, $topo, [linePayload($a), linePayload($b), linePayload($c)])->assertOk();
    expect(TopoLine::withTrashed()->count())->toBe(3)
        ->and($topo->lines()->count())->toBe(3);
});

test('una variante guarda la línea de la que nace', function () {
    $zone = makeZone(makeSpot());
    [$parent, $variant] = [makeRoute($zone, ['name' => 'Directa']), makeRoute($zone, ['name' => 'Variante', 'line' => 2])];
    $topo = makeTopo($zone);
    $this->actingAs(User::factory()->create());

    // La variante va primero en el payload: el servidor guarda antes la línea madre
    syncLines($zone, $topo, [linePayload($variant, ['branch_of' => $parent->id]), linePayload($parent)])->assertOk();

    $parentLine = $topo->lines()->where('climbable_id', $parent->id)->first();
    expect($topo->lines()->where('climbable_id', $variant->id)->first()->branch_of_id)->toBe($parentLine->id);
});

test('guardar rechaza datos inválidos', function (Closure $payload, string $error) {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone);
    $second = makeRoute($zone, ['name' => 'Otra', 'line' => 2]);
    $foreign = makeRoute(makeZone(makeSpot(['name' => 'Otro sector'])));
    $topo = makeTopo($zone);
    $this->actingAs(User::factory()->create());

    syncLines($zone, $topo, $payload($route, $second, $foreign))->assertUnprocessable()->assertJsonValidationErrors($error);
    expect(TopoLine::count())->toBe(0);
})->with([
    'punto fuera de la foto' => [fn ($r) => [linePayload($r, ['points' => [[0.2, 1.2], [0.2, 0.1]]])], 'lines.0.points.0.1'],
    'un solo punto' => [fn ($r) => [linePayload($r, ['points' => [[0.2, 0.9]]])], 'lines.0.points'],
    'marca desconocida' => [fn ($r) => [linePayload($r, ['markers' => ['end' => 'chapas']])], 'lines.0.markers.end'],
    'vía de otra zona' => [fn ($r, $s, $f) => [linePayload($f)], 'lines'],
    'variante de una línea que no está' => [fn ($r, $s) => [linePayload($r, ['branch_of' => $s->id])], 'lines'],
    'variantes en círculo' => [fn ($r, $s) => [linePayload($r, ['branch_of' => $s->id]), linePayload($s, ['branch_of' => $r->id])], 'lines'],
]);

test('en un sector de boulder solo se aceptan boulders', function () {
    $spot = makeSpot(['climbing_type_id' => 2]);
    $zone = makeZone($spot);
    $route = makeRoute($zone); // una vía en un sector de boulder (no debería estar)
    $topo = makeTopo($zone);

    $this->actingAs(User::factory()->create());
    syncLines($zone, $topo, [linePayload($route)])->assertUnprocessable();
});

test('si alguien guardó entremedio, responde 409 y no pisa sus cambios', function () {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone);
    $topo = makeTopo($zone);
    $this->actingAs(User::factory()->create());
    $staleVersion = $topo->linesVersion();

    syncLines($zone, $topo, [linePayload($route)])->assertOk();
    syncLines($zone, $topo, [], $staleVersion)->assertStatus(409);

    expect($topo->lines()->count())->toBe(1);
});

test('guardar no toca la línea de una vía que está en la papelera', function () {
    $zone = makeZone(makeSpot());
    $kept = makeRoute($zone);
    $trashed = makeRoute($zone, ['name' => 'En la papelera', 'line' => 2]);
    $topo = makeTopo($zone);
    makeLine($topo, $trashed);
    $trashed->delete();
    $this->actingAs(User::factory()->create());

    syncLines($zone, $topo, [linePayload($kept)])->assertOk();

    expect($topo->lines()->where('climbable_id', $trashed->id)->exists())->toBeTrue();
});

test('invitados y usuarios sin verificar no pueden guardar líneas', function () {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone);
    $topo = makeTopo($zone);

    syncLines($zone, $topo, [linePayload($route)])->assertUnauthorized();
    $this->actingAs(User::factory()->unverified()->create());
    expect(syncLines($zone, $topo, [linePayload($route)])->status())->not->toBe(200);
    expect(TopoLine::count())->toBe(0);
});

// --- Alta rápida de vías desde el editor ---

test('el editor crea una vía nueva y la devuelve en JSON', function () {
    $zone = makeZone(makeSpot());

    $this->actingAs(User::factory()->create())
        ->postJson("/spots/{$zone->spot_id}/zone/{$zone->id}/vias/rapida", ['climb' => [
            'line' => 11, 'name' => 'Nueva línea', 'grade_id' => gradeId('YDS', '5.10a'),
        ]])
        ->assertCreated()
        ->assertJson(['line' => 11, 'name' => 'Nueva línea', 'grade' => '5.10a', 'band' => 'medium']);

    expect($zone->climbingRoutes()->where('name', 'Nueva línea')->exists())->toBeTrue();
});

test('el alta rápida valida como el formulario', function () {
    $zone = makeZone(makeSpot());

    $this->actingAs(User::factory()->create())
        ->postJson("/spots/{$zone->spot_id}/zone/{$zone->id}/vias/rapida", ['climb' => ['name' => '']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('climb.name');
});

// --- Coherencia: una zona, un conjunto de fotos (el topo) y un lugar para editar cada cosa ---

test('la miniatura de la zona en el sector es la primera foto del topo; sin topo, la foto antigua', function () {
    $spot = makeSpot();
    $withTopo = makeZone($spot, ['name' => 'Con topo', 'image' => 'antigua.jpg']);
    makeTopo($withTopo, ['image' => 'topo.jpg', 'image_sm' => 'topo-sm.jpg', 'image_thumb' => 'topo-thumb.jpg', 'position' => 0]);
    makeTopo($withTopo, ['image' => 'segunda.jpg', 'position' => 1]);
    makeZone($spot, ['name' => 'Sin topo', 'image' => 'solo-antigua.jpg']);
    makeZone($spot, ['name' => 'Sin fotos', 'image' => null]);

    $this->get("/spots/{$spot->id}")
        ->assertOk()
        ->assertSee('topos/topo-thumb.jpg', false) // miniatura de 400 px, no la de 1200
        ->assertDontSee('zones/antigua.jpg', false)
        ->assertSee('zones/solo-antigua.jpg', false)
        ->assertSee('zone-card-placeholder', false);
});

test('«Editar zona» no tiene campo de foto: lista las fotos del topo, y avisa si solo hay la foto antigua', function () {
    $spot = makeSpot();
    $zone = makeZone($spot, ['image' => 'antigua.jpg']);
    $this->actingAs(User::factory()->create());
    $url = "/spots/{$spot->id}/zone/{$zone->id}/editar";

    $this->get($url)->assertOk()
        ->assertDontSee('name="zone[image]"', false)
        ->assertSee('Foto antigua')
        ->assertSee('Crear el topo: subir una foto limpia');

    $topo = makeTopo($zone, ['caption' => 'Pared sur']);
    makeLine($topo, makeRoute($zone));
    $this->get($url)->assertOk()
        ->assertDontSee('Foto antigua')
        ->assertSee('Foto 1: Pared sur')
        ->assertSee('1 línea dibujada')
        ->assertSee('Portada')
        ->assertSee('Agregar otra foto');
});

test('editar la zona solo cambia nombre y detalles (la foto ya no se sube aquí)', function () {
    $zone = makeZone(makeSpot(), ['image' => 'antigua.jpg']);

    $this->actingAs(User::factory()->create())->put("/spots/{$zone->spot_id}/zone/{$zone->id}/editar", ['zone' => [
        'name' => 'Nuevo nombre',
        'image' => UploadedFile::fake()->image('otra.jpg', 1600, 1200),
    ]])->assertRedirect("/spots/{$zone->spot_id}/zone/{$zone->id}");

    expect($zone->fresh()->only('name', 'image'))->toBe(['name' => 'Nuevo nombre', 'image' => 'antigua.jpg']);
});

test('con topo, el lápiz de la tabla abre el editor en la foto donde está la línea; sin topo, el formulario', function () {
    $zone = makeZone(makeSpot());
    $drawn = makeRoute($zone, ['name' => 'Dibujada']);
    $loose = makeRoute($zone, ['name' => 'Sin línea', 'line' => 2]);
    $url = "/spots/{$zone->spot_id}/zone/{$zone->id}";
    $this->actingAs(User::factory()->create());

    $this->get($url)->assertSee("{$url}/vias/{$drawn->id}/editar", false);

    $first = makeTopo($zone, ['position' => 0]);
    $second = makeTopo($zone, ['position' => 1]);
    makeLine($second, $drawn);

    $this->get($url)
        ->assertSee(topoUrl($zone, "/{$second->id}/editar?via={$drawn->id}"), false)
        ->assertSee(topoUrl($zone, "/{$first->id}/editar?via={$loose->id}"), false)
        ->assertSee('Editar Dibujada en el topo');
});

test('con topo, los formularios antiguos de vía redirigen al editor', function () {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone);
    $topo = makeTopo($zone);
    $base = "/spots/{$zone->spot_id}/zone/{$zone->id}";
    $this->actingAs(User::factory()->create());

    $this->get("{$base}/vias/nueva")->assertRedirect(topoUrl($zone, "/{$topo->id}/editar?nueva=1"));
    $this->get("{$base}/vias/{$route->id}/editar")->assertRedirect(topoUrl($zone, "/{$topo->id}/editar?via={$route->id}"));
});

test('el editor cambia los datos de una vía (JSON) con la misma validación y queda en el historial', function () {
    $zone = makeZone(makeSpot());
    $route = makeRoute($zone, ['name' => 'Vieja', 'line' => 1]);
    $url = "/spots/{$zone->spot_id}/zone/{$zone->id}/vias/{$route->id}/rapida";
    $this->actingAs(User::factory()->create());

    $this->putJson($url, ['climb' => ['name' => '']])->assertUnprocessable()->assertJsonValidationErrors('climb.name');

    $this->putJson($url, ['climb' => ['name' => 'Nueva', 'line' => 4, 'grade_id' => gradeId('YDS', '5.12a')]])
        ->assertOk()
        ->assertJson(['id' => $route->id, 'name' => 'Nueva', 'line' => 4, 'band' => 'hard']);

    expect($route->fresh()->only('name', 'line'))->toBe(['name' => 'Nueva', 'line' => 4])
        ->and(Activity::where('subject_type', 'route')->where('event', 'updated')->exists())->toBeTrue();
});

test('el editor ya no gestiona fotos: enlaza a «Editar zona» y muestra pestañas si hay varias', function () {
    $zone = makeZone(makeSpot(), ['name' => 'Catedral']);
    $first = makeTopo($zone, ['caption' => 'Izquierda', 'position' => 0]);
    makeTopo($zone, ['caption' => 'Derecha', 'position' => 1]);

    $this->actingAs(User::factory()->create())
        ->get(topoUrl($zone, "/{$first->id}/editar"))
        ->assertOk()
        ->assertSee('Topo de Catedral')
        ->assertDontSee('Ajustes de la foto')
        ->assertSee("/spots/{$zone->spot_id}/zone/{$zone->id}/editar#fotos", false)
        ->assertSeeInOrder(['Foto 1: Izquierda', 'Foto 2: Derecha'])
        ->assertSee('data-editor-climb-field="name"', false)
        ->assertSee('Guardar cambios');
});

// --- Imágenes en WebP: portadas de sector y blog con versión liviana ---

test('la portada de un sector se guarda en WebP a 1600×1200 con su versión de 800×600', function () {
    $name = ImageUploader::storeCover(UploadedFile::fake()->image('sector.jpg', 4000, 3000), ImageUploader::SPOTS);
    $disk = Storage::disk('s3');

    expect($name)->toEndWith('.webp');
    [$w, $h, $type] = getimagesizefromstring($disk->get(ImageUploader::SPOTS.$name));
    expect([$w, $h, $type])->toBe([1600, 1200, IMAGETYPE_WEBP]);

    $small = ImageUploader::smallName($name);
    [$w, $h] = getimagesizefromstring($disk->get(ImageUploader::SPOTS.$small));
    expect([$w, $h])->toBe([800, 600]);
});

test('una portada chica no se agranda (solo se recorta a 4:3)', function () {
    $name = ImageUploader::storeCover(UploadedFile::fake()->image('chica.jpg', 1000, 1000), ImageUploader::BLOG);
    [$w, $h] = getimagesizefromstring(Storage::disk('s3')->get(ImageUploader::BLOG.$name));

    expect($w)->toBeLessThanOrEqual(1000)->and(round($w / $h, 2))->toBe(1.33);
});

test('srcset de portadas: las WebP con versión liviana, las JPEG antiguas con una sola', function () {
    $new = ImageUploader::cover(ImageUploader::SPOTS, 'abc.webp');
    expect($new['src'])->toEndWith('/abc-sm.webp')
        ->and($new['srcset'])->toContain('abc-sm.webp 800w')->toContain('abc.webp 1600w');

    $legacy = ImageUploader::cover(ImageUploader::SPOTS, 'viejo.jpg');
    expect($legacy['src'])->toEndWith('/viejo.jpg')
        ->and($legacy['srcset'])->toEndWith('viejo.jpg 800w');
});

test('al crear un sector la foto queda en WebP y la página usa srcset', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/spots/nuevo', spotPayload(['image' => UploadedFile::fake()->image('s.jpg', 2000, 1500)]));
    $spot = Spot::latest('id')->first();

    expect($spot->image)->toEndWith('.webp');
    $this->get("/spots/{$spot->id}")->assertSee(ImageUploader::smallName($spot->image).' 800w', false);
});

test('borrar un artículo borra su portada y su versión liviana', function () {
    $name = ImageUploader::storeCover(UploadedFile::fake()->image('b.jpg', 1600, 1200), ImageUploader::BLOG);
    ImageUploader::deleteCover(ImageUploader::BLOG, $name);

    Storage::disk('s3')->assertMissing(ImageUploader::BLOG.$name);
    Storage::disk('s3')->assertMissing(ImageUploader::BLOG.ImageUploader::smallName($name));
});
