<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

// Portada: la invitación a aportar (#colabora) lleva a cada visitante a su siguiente paso real

beforeEach(function () {
    seedClimbingCatalog();
});

test('un invitado ve crear cuenta e iniciar sesión', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('id="colabora"', false)
        ->assertSee(route('register'))
        ->assertSee('Ya tengo cuenta')
        ->assertDontSee(route('spots.community.create'));
});

test('un usuario sin verificar ve verificar su correo', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get('/')
        ->assertOk()
        ->assertSee('Verificar mi correo')
        ->assertSee(route('verification.notice'))
        ->assertDontSee(route('spots.community.create'));
});

test('un usuario verificado va directo a agregar un sector', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk()
        ->assertSee('Agregar un sector')
        ->assertSee(route('spots.community.create'))
        ->assertDontSee('Crear cuenta');
});

test('la portada funciona sin sectores', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Todavía no hay sectores publicados')
        ->assertDontSee('id="map"', false)
        ->assertDontSee('Ver todos los sectores');
});

test('las cards muestran región, tipo y líneas, también en sectores mixtos', function () {
    DB::table('climbing_types')->insert(['id' => 3, 'name' => 'Mixta']);
    $spot = makeSpot(['name' => 'El Arenal', 'climbing_type_id' => 3, 'region' => 'Región de Valparaíso, Chile']);
    $zone = makeZone($spot);
    makeRoute($zone);
    makeRoute($zone, ['name' => 'Otra', 'line' => 2]);
    App\Models\Boulder::create(['zone_id' => $zone->id, 'name' => 'El bloque', 'line' => 3, 'grade_id' => gradeId('V-scale', 'V0')]);

    expect($spot->load(['zones' => fn ($q) => $q->withCount(['climbingRoutes', 'boulders'])])->linesSummary())
        ->toBe('2 vías y 1 boulder en 1 zona')
        ->and($spot->shortRegion())->toBe('Región de Valparaíso');

    $this->get('/')
        ->assertSee('Región de Valparaíso')
        ->assertDontSee('Región de Valparaíso, Chile')
        ->assertSee('Mixta · 5.9 · V0 · 2 vías y 1 boulder en 1 zona')
        ->assertSee('<a class="spot-link" href="' . route('public.spot', $spot) . '">El Arenal</a>', false);
});

test('un sector sin líneas lo dice en vez de mostrar ceros', function () {
    makeSpot(['name' => 'Recién llegado']);

    $this->get('/')->assertSee('Sin líneas cargadas aún');
});

test('las cards muestran el rango de grados en el sistema preferido del usuario', function () {
    $spot = makeSpot(['name' => 'La Fisura']);
    $zone = makeZone($spot);
    makeRoute($zone, ['grade_id' => gradeId('YDS', '5.10a')]);
    makeRoute($zone, ['name' => 'Dura', 'line' => 2, 'grade_id' => gradeId('YDS', '5.12a')]);
    makeRoute($zone, ['name' => 'Proyecto', 'line' => 3, 'grade_id' => null]);

    // Sin preferencia: el sistema en que se cargaron
    $this->get('/')->assertSee('Deportiva · 5.10a–5.12a · 3 vías en 1 zona');

    // Con Francés como sistema preferido de vías: convertido
    $french = App\Models\GradeSystem::where('name', 'Francés')->first();
    $user = User::factory()->create(['route_grade_system_id' => $french->id]);
    $this->actingAs($user)->get('/')->assertSee('Deportiva · 6a–7a+ · 3 vías en 1 zona');
});

test('el listado /spots también muestra el rango de grados (paginado)', function () {
    $zone = makeZone(makeSpot(['name' => 'Paginado']));
    makeRoute($zone, ['grade_id' => gradeId('YDS', '5.10a')]);

    $this->get('/spots')->assertOk()->assertSee('Deportiva · 5.10a · 1 vía en 1 zona');
});

test('las cards dicen quién actualizó el sector y cuándo', function () {
    $editor = User::factory()->create(['username' => 'cordada']);
    $this->actingAs($editor);
    $spot = makeSpot(['name' => 'Con historial']); // Auditable registra el alta con el usuario autenticado
    $spot->update(['description' => '<p>Descripción corregida por la comunidad, con más detalle del acceso.</p>']);
    auth()->logout();

    $this->get('/')
        ->assertSee('Actualizado')
        ->assertSee('por <a class="spot-edit-user" href="' . route('profile.index', $editor->id) . '">cordada</a>', false);
});

test('el mapa invita a sumar sectores en vez de solo contarlos', function () {
    makeSpot();

    $this->get('/')
        ->assertSee('Dónde escalar')
        ->assertSee('Actualmente tenemos 1 sector.')
        ->assertSee('Ayúdanos a sumar más');
});

test('un verificado va directo al formulario desde "¿Falta un sector?" y el mapa', function () {
    makeSpot();

    $html = $this->actingAs(User::factory()->create())->get('/')->getContent();
    expect(substr_count($html, 'href="' . route('spots.community.create') . '"'))->toBe(3); // ¿Falta un sector?, mapa e invitación
});

test('un artículo de un autor eliminado no deja un link vacío', function () {
    $author = User::factory()->create();
    App\Models\Entry::create(['user_id' => $author->id, 'title' => 'Huérfano', 'image' => 'x.jpg', 'description' => '<p>Contenido del artículo de prueba con texto suficiente.</p>']);
    DB::table('entries')->update(['user_id' => null]);

    $this->get('/')->assertSee('Usuario eliminado')->assertDontSee('class="entry-author"', false);
});

test('/spots usa la misma invitación que la portada, según quién visita', function () {
    makeSpot(['name' => 'Invitación']);

    $this->get('/spots')
        ->assertOk()
        ->assertSee('¿Falta un sector en la guía?')
        ->assertSee(route('register'))
        ->assertDontSee('Colabora con el proyecto');

    $this->actingAs(User::factory()->create())
        ->get('/spots')
        ->assertSee('Agregar un sector')
        ->assertDontSee('Crear cuenta');
});

test('/spots vacío invita a sumar el primero', function () {
    $this->get('/spots')->assertOk()->assertSee('Suma el primero')->assertSee('href="#colabora"', false);

    $this->actingAs(User::factory()->create())
        ->get('/spots')
        ->assertSee('href="' . route('spots.community.create') . '" class="button-outline">Suma el primero', false);
});

test('el landmark de búsqueda de /spots no envuelve los resultados', function () {
    makeSpot(['name' => 'Landmark']);

    $html = $this->get('/spots')->assertOk()->getContent();
    $search = substr($html, strpos($html, 'role="search"'), strpos($html, 'data-spots-panel') - strpos($html, 'role="search"'));

    expect(substr_count($html, 'role="search"'))->toBe(1)
        ->and($search)->not->toContain('class="spot"')
        ->and($html)->toContain('<h2 class="sr-only">Resultados</h2>');
});

test('el detalle de un sector mixto cuenta vías y boulders y muestra el rango de grados', function () {
    DB::table('climbing_types')->insert(['id' => 3, 'name' => 'Mixta']);
    $spot = makeSpot(['name' => 'Mixto', 'climbing_type_id' => 3]);
    $routes = makeZone($spot, ['name' => 'Pared']);
    makeRoute($routes, ['grade_id' => gradeId('YDS', '5.10a')]);
    makeRoute($routes, ['name' => 'Otra', 'line' => 2, 'grade_id' => gradeId('YDS', '5.12a')]);
    $blocks = makeZone($spot, ['name' => 'Bloques']);
    App\Models\Boulder::create(['zone_id' => $blocks->id, 'name' => 'El bloque', 'line' => 1, 'grade_id' => gradeId('V-scale', 'V3')]);

    $this->get(route('public.spot', $spot))
        ->assertOk()
        ->assertSeeInOrder(['<dt>Vías</dt>', '<dd>2</dd>', '<dt>Boulders</dt>', '<dd>1</dd>'], false)
        ->assertSee('<span>Vías</span> 5.10a–5.12a', false)
        ->assertSee('<span>Boulders</span> V3', false)
        ->assertSee('1 boulder')
        ->assertDontSee('0 vías');
});

test('un sector anterior al historial dice cuándo y quién lo agregó', function () {
    $author = User::factory()->create(['username' => 'pionera']);
    $spot = makeSpot(['name' => 'Antiguo', 'user_id' => $author->id]);
    DB::table('activity_log')->delete();

    $this->get(route('public.spot', $spot))
        ->assertOk()
        ->assertSee('Agregado')
        ->assertSee(route('profile.index', $author->id))
        ->assertSee('Ver historial');
});
