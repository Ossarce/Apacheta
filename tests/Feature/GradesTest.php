<?php

use App\Models\Activity;
use App\Models\ClimbingRoute;
use App\Models\Grade;
use App\Models\GradeSystem;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Grados unificados: catálogo admin, papelera, conversión, formularios y página de zona

beforeEach(function () {
    seedClimbingCatalog();
    $this->admin = User::factory()->superuser()->create();
});

// --- Catálogo base ---

test('la migración siembra los cuatro sistemas con su escala común', function () {
    expect(GradeSystem::pluck('discipline', 'name')->all())->toEqual([
        'V-scale' => 'boulder', 'YDS' => 'route', 'Fontainebleau' => 'boulder', 'Francés' => 'route',
    ]);

    $yds = Grade::find(gradeId('YDS', '5.10a'));
    $french = GradeSystem::where('name', 'Francés')->first();
    expect($yds->equivalentIn($french)->name)->toBe('6a')
        ->and(Grade::find(gradeId('V-scale', 'V4'))->equivalentIn(GradeSystem::where('name', 'Fontainebleau')->first())->name)->toBe('6B')
        ->and($yds->band())->toBe('medium');
});

test('el seeder no duplica un grado que ya existe con otras mayúsculas', function () {
    // En MySQL (collation _ci) insertar "V3" junto a "v3" rompe el índice único (grade_system_id, name)
    $vScale = GradeSystem::where('name', 'V-scale')->value('id');
    DB::table('grades')->where('grade_system_id', $vScale)->where('name', 'V3')->update(['name' => 'v3']);

    (new Database\Seeders\GradeSeeder())->run();

    expect(DB::table('grades')->where('grade_system_id', $vScale)->whereIn('name', ['v3', 'V3'])->count())->toBe(1);
});

test('la migración re-mapea los grados viejos, deja "¿?" sin grado y corrige el historial', function () {
    // Vuelve al esquema anterior con datos y migra de nuevo
    $spot = makeSpot();
    $zone = makeZone($spot);
    // Solo unify_grades: por --path no depende de cuántas migraciones vengan después
    Artisan::call('migrate:rollback', ['--path' => 'database/migrations/2026_10_10_000000_unify_grades.php']);
    DB::table('activity_log')->delete();
    DB::table('route_grades')->truncate();
    DB::table('route_grades')->insert([
        ['id' => 1, 'route_grade' => '¿?'],
        ['id' => 2, 'route_grade' => '5.9'],
        ['id' => 3, 'route_grade' => '5.10a'],
    ]);
    DB::table('climbing_routes')->insert([
        ['id' => 1, 'zone_id' => $zone->id, 'name' => 'Sin grado', 'grade_id' => 1],
        ['id' => 2, 'zone_id' => $zone->id, 'name' => 'La diez', 'grade_id' => 3],
    ]);
    DB::table('activity_log')->insert([
        'subject_type' => 'route', 'subject_id' => 2, 'spot_id' => $spot->id, 'event' => 'updated',
        'changes' => json_encode(['grade_id' => [2, 3]]),
    ]);

    Artisan::call('migrate');

    expect(DB::table('climbing_routes')->where('id', 1)->value('grade_id'))->toBeNull()
        ->and(ClimbingRoute::find(2)->grade->fullName())->toBe('5.10a (YDS)')
        ->and(Activity::first()->changeSet()['grade_id'])->toBe([gradeId('YDS', '5.9'), gradeId('YDS', '5.10a')])
        ->and(Schema::hasTable('route_grades'))->toBeFalse();
});

// --- Admin ---

test('solo el superusuario entra a grados y sistemas', function () {
    $this->actingAs(User::factory()->moderator()->create())->get('/admin/grados')->assertRedirect(route('public.home'));
    $this->actingAs($this->admin)->get('/admin/grados')->assertOk()->assertSee('5.10a')->assertSee('6B+');
    $this->actingAs($this->admin)->get('/admin/sistemas-de-graduacion')->assertOk()->assertSee('Fontainebleau');
});

test('filtra grados por búsqueda, disciplina y sistema', function () {
    $french = GradeSystem::where('name', 'Francés')->first();

    $this->actingAs($this->admin)->get("/admin/grados?sistema={$french->id}")
        ->assertSee('7a+')->assertDontSee('V-scale</span>', false);
    $this->actingAs($this->admin)->get('/admin/grados?disciplina=boulder&q=V1')
        ->assertSee('V12')->assertDontSee('YDS</span>', false);
});

test('crea, edita, retira y restaura un grado', function () {
    $yds = GradeSystem::where('name', 'YDS')->first();

    $this->actingAs($this->admin)->post('/admin/grados', ['grade_system_id' => $yds->id, 'name' => '5.10a/b', 'difficulty' => 115])
        ->assertRedirect();
    $grade = Grade::where('name', '5.10a/b')->firstOrFail();

    $this->actingAs($this->admin)->post('/admin/grados', ['grade_system_id' => $yds->id, 'name' => '5.10a/b', 'difficulty' => 115])
        ->assertSessionHasErrors('name');

    $this->actingAs($this->admin)->put("/admin/grados/{$grade->id}", ['grade_system_id' => $yds->id, 'name' => '5.10a/b', 'difficulty' => 116]);
    expect($grade->fresh()->difficulty)->toBe(116);

    $this->actingAs($this->admin)->delete("/admin/grados/{$grade->id}");
    expect(Grade::find($grade->id))->toBeNull();

    // Con el retirado, el mismo nombre se rechaza (hay que restaurarlo)
    $this->actingAs($this->admin)->post('/admin/grados', ['grade_system_id' => $yds->id, 'name' => '5.10a/b', 'difficulty' => 115])
        ->assertSessionHasErrors('name');

    $this->actingAs($this->admin)->post("/admin/grados/{$grade->id}/restaurar");
    expect(Grade::find($grade->id))->not->toBeNull();

    expect(Activity::where('subject_type', 'grade')->pluck('event')->all())->toBe(['created', 'updated', 'deleted', 'restored'])
        ->and(Activity::where('subject_type', 'grade')->pluck('visibility')->unique()->all())->toBe(['admin']);
});

test('no cambia la disciplina de un sistema con grados en uso', function () {
    $yds = GradeSystem::where('name', 'YDS')->first();
    makeRoute(makeZone(makeSpot()));

    $this->actingAs($this->admin)->put("/admin/sistemas-de-graduacion/{$yds->id}", ['name' => 'YDS', 'discipline' => 'boulder']);
    expect($yds->fresh()->discipline)->toBe('route');
});

// --- Asignación y papelera ---

test('un grado retirado no se asigna, pero la vía que lo tenía lo conserva y lo muestra', function () {
    $spot = makeSpot();
    $zone = makeZone($spot);
    $route = makeRoute($zone, ['grade_id' => gradeId('YDS', '5.10a')]);
    Grade::find(gradeId('YDS', '5.10a'))->delete();
    $user = User::factory()->create();

    // Nueva vía con el grado retirado: rechazada
    $this->actingAs($user)->post("/spots/{$spot->id}/zone/{$zone->id}/vias/nueva", ['climb' => [
        'name' => 'Otra', 'grade_id' => gradeId('YDS', '5.10a'),
    ]])->assertSessionHasErrors('climb.grade_id');

    // El formulario de la vía existente lo ofrece marcado como retirado
    $this->actingAs($user)->get("/spots/{$spot->id}/zone/{$zone->id}/vias/{$route->id}/editar")->assertSee('5.10a (retirado)');

    // La vía existente se puede guardar sin cambiar su grado
    $this->actingAs($user)->put("/spots/{$spot->id}/zone/{$zone->id}/vias/{$route->id}", ['climb' => [
        'name' => 'La fisura renombrada', 'grade_id' => gradeId('YDS', '5.10a'),
    ]])->assertRedirect(route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]));
    expect($route->fresh()->name)->toBe('La fisura renombrada')
        ->and($route->fresh()->grade_id)->toBe(gradeId('YDS', '5.10a'));

    $this->get("/spots/{$spot->id}/zone/{$zone->id}")->assertSee('5.10a');
});

test('una vía no acepta grados de boulder y puede quedar sin grado', function () {
    $spot = makeSpot();
    $zone = makeZone($spot);
    $user = User::factory()->create();

    $this->actingAs($user)->post("/spots/{$spot->id}/zone/{$zone->id}/vias/nueva", ['climb' => [
        'name' => 'Mal grado', 'grade_id' => gradeId('V-scale', 'V4'),
    ]])->assertSessionHasErrors('climb.grade_id');

    $this->actingAs($user)->post("/spots/{$spot->id}/zone/{$zone->id}/vias/nueva", ['climb' => [
        'name' => 'Proyecto', 'grade_id' => '',
    ]])->assertRedirect(route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]));
    expect(ClimbingRoute::where('name', 'Proyecto')->value('grade_id'))->toBeNull();
});

// --- Página de zona ---

test('la zona ordena por dificultad, muestra la distribución y convierte al sistema preferido', function () {
    $spot = makeSpot();
    $zone = makeZone($spot);
    makeRoute($zone, ['name' => 'Fácil', 'grade_id' => gradeId('YDS', '5.9'), 'line' => 1]);
    makeRoute($zone, ['name' => 'Dura', 'grade_id' => gradeId('YDS', '5.12a'), 'line' => 2]);
    makeRoute($zone, ['name' => 'Proyecto', 'grade_id' => null, 'line' => 3]);

    $this->get("/spots/{$spot->id}/zone/{$zone->id}")
        ->assertOk()
        ->assertSee('data-grade="100"', false)
        ->assertSee('data-band="none"', false)
        ->assertSee('Distribución por dificultad')
        ->assertSee('Sin grado');

    $user = User::factory()->create(['route_grade_system_id' => GradeSystem::where('name', 'Francés')->value('id')]);
    $this->actingAs($user)->get("/spots/{$spot->id}/zone/{$zone->id}")
        ->assertSee('7a+')
        ->assertSee('Original: 5.12a (YDS)');
});

test('el usuario elige el sistema en que ve los grados', function () {
    $user = User::factory()->create();
    $user->profile()->create(['first_name' => 'Ana']);
    $french = GradeSystem::where('name', 'Francés')->first();
    $font = GradeSystem::where('name', 'Fontainebleau')->first();

    $this->actingAs($user)->put("/profile/{$user->id}", [
        'profile' => ['first_name' => 'Ana'],
        'grades' => ['route_system_id' => $french->id, 'boulder_system_id' => $french->id],
    ])->assertSessionHasErrors('grades.boulder_system_id');

    $this->actingAs($user)->put("/profile/{$user->id}", [
        'profile' => ['first_name' => 'Ana'],
        'grades' => ['route_system_id' => $french->id, 'boulder_system_id' => $font->id],
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->preferredGradeSystem('route')->is($french))->toBeTrue()
        ->and($user->fresh()->preferredGradeSystem('boulder')->is($font))->toBeTrue();
});
