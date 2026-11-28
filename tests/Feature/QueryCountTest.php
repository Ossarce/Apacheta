<?php

use App\Models\Activity;
use App\Models\Topo;
use App\Models\TopoLine;
use App\Models\User;
use App\Support\CatalogCache;
use Illuminate\Support\Facades\DB;

// Sin consultas por fila (N+1): el número de consultas de estas páginas no crece con el contenido.
// Importa en el servidor de 1 GB, donde cada consulta pasa por Postgres.

beforeEach(function () {
    seedClimbingCatalog();
});

function queriesFor(callable $request): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $request();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

// Zona con topo y $count vías, cada una con un grado distinto (el color de la línea depende del sistema del grado)
function zoneWithTopo(int $count): array
{
    $spot = makeSpot(['name' => "Sector {$count}"]);
    $zone = makeZone($spot);
    $topo = Topo::create(['zone_id' => $zone->id, 'image' => 't.jpg', 'width' => 2000, 'height' => 1500]);
    $grades = ['5.6', '5.9', '5.10a', '5.11a', '5.12a'];
    foreach (range(1, $count) as $i) {
        $route = makeRoute($zone, ['name' => "Vía {$i}", 'line' => $i, 'grade_id' => gradeId('YDS', $grades[$i - 1])]);
        TopoLine::create([
            'topo_id' => $topo->id,
            'climbable_type' => $route->getMorphClass(),
            'climbable_id' => $route->id,
            'points' => [[0.1 * $i, 0.9], [0.1 * $i, 0.1]],
        ]);
    }

    return [$spot, $zone];
}

test('la zona con topo hace las mismas consultas con 1 o 5 vías', function () {
    [$spotA, $zoneA] = zoneWithTopo(1);
    [$spotB, $zoneB] = zoneWithTopo(5);

    $one = queriesFor(fn () => $this->get(route('public.zone', ['spot' => $spotA, 'zone' => $zoneA]))->assertOk());
    $five = queriesFor(fn () => $this->get(route('public.zone', ['spot' => $spotB, 'zone' => $zoneB]))->assertOk());

    expect($five)->toBe($one);
});

test('el perfil no hace consultas por cada aporte', function () {
    $author = User::factory()->create();
    $this->actingAs($author);

    $spot = makeSpot();
    $zone = makeZone($spot);
    makeRoute($zone, ['name' => 'Primera']);
    $few = queriesFor(fn () => $this->get(route('profile.index', $author->id))->assertOk());

    foreach (range(2, 5) as $i) {
        makeRoute(makeZone($spot, ['name' => "Zona {$i}"]), ['name' => "Vía {$i}"]);
    }
    expect(Activity::where('user_id', $author->id)->count())->toBeGreaterThan(5);

    $many = queriesFor(fn () => $this->get(route('profile.index', $author->id))->assertOk());

    expect($many)->toBe($few);
});

test('el mapa de la portada sale de la caché y se actualiza al agregar o editar un sector', function () {
    $spot = makeSpot(['name' => 'Piedra Rajada']);
    $this->get('/')->assertSee('Piedra Rajada');

    // La segunda visita no vuelve a consultar los sectores del mapa
    $cached = queriesFor(fn () => $this->get('/')->assertOk());
    CatalogCache::forget();
    $fresh = queriesFor(fn () => $this->get('/')->assertOk());
    expect($cached)->toBeLessThan($fresh);

    // Editar o crear un sector vacía la caché: el mapa muestra lo nuevo
    $spot->update(['name' => 'Piedra Partida']);
    makeSpot(['name' => 'Las Chilcas']);
    $this->get('/')->assertSee('Piedra Partida', false)->assertSee('Las Chilcas', false);
});
