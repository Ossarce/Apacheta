<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

// Catálogos mínimos para crear sectores y vías
function seedClimbingCatalog(): void
{
    Illuminate\Support\Facades\DB::table('climbing_types')->insert([
        ['id' => 1, 'name' => 'Deportiva'],
        ['id' => 2, 'name' => 'Boulder'],
    ]);
    App\Support\DatabaseSequences::sync(['climbing_types']); // Postgres: ids explícitos
    // Los grados (V-scale, Fontainebleau, YDS, Francés) los siembra la migración unify_grades
}

// Id de un grado sembrado: gradeId('YDS', '5.10a')
function gradeId(string $system, string $name): int
{
    return App\Models\Grade::withTrashed()
        ->whereHas('system', fn ($q) => $q->withTrashed()->where('name', $system))
        ->where('name', $name)
        ->value('id');
}

function makeSpot(array $attributes = []): App\Models\Spot
{
    return App\Models\Spot::create(array_merge([
        'user_id' => null,
        'name' => 'Sector de prueba',
        'climbing_type_id' => 1,
        'image' => 'foto.jpg',
        'description' => '<p>Un sector de prueba con roca buena y sombra en la tarde.</p>',
        'region' => 'Valparaíso',
        'latitude' => -33.1,
        'longitude' => -71.5,
    ], $attributes));
}

function makeZone(App\Models\Spot $spot, array $attributes = []): App\Models\Zone
{
    return App\Models\Zone::create(array_merge(['spot_id' => $spot->id, 'name' => 'Muro norte', 'image' => 'z.jpg'], $attributes));
}

function makeRoute(App\Models\Zone $zone, array $attributes = []): App\Models\ClimbingRoute
{
    return App\Models\ClimbingRoute::create(array_merge(['zone_id' => $zone->id, 'name' => 'La fisura', 'grade_id' => gradeId('YDS', '5.9'), 'line' => 1], $attributes));
}
