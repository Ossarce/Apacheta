<?php

use App\Models\Entry;
use App\Models\EntryCategory;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Escribir en el blog (/blog/…): permisos del grupo "Blog", fuera de /admin y /moderacion.
// Etiquetas: pool compartido sin duplicados (mayúsculas, tildes, espacios) + sugerencias de parecidas.

beforeEach(function () {
    Storage::fake('s3'); // nunca subir a R2 en los tests
});

// Usuario con un rol nuevo que solo tiene estos permisos
function userWithPermissions(array $permissions): User
{
    $role = Role::create(['role' => 'rol-' . uniqid()]);
    foreach ($permissions as $permission) {
        RolePermission::create(['role_id' => $role->id, 'permission' => $permission]);
    }

    return User::factory()->create(['role_id' => $role->id]);
}

function entryPayload(array|string $tags, array $overrides = []): array
{
    return ['entry' => array_merge([
        'title' => 'Mi primera vía larga',
        'tags' => $tags,
        'image' => UploadedFile::fake()->image('foto.jpg', 1200, 900),
        'description' => '<p>' . str_repeat('Una jornada larga en la pared con buena roca. ', 3) . '</p>',
    ], $overrides)];
}

function makeEntry(User $author, array $tags = []): Entry
{
    $entry = Entry::create([
        'user_id' => $author->id,
        'title' => 'Artículo de ' . $author->username,
        'image' => 'foto.jpg',
        'description' => '<p>' . str_repeat('Contenido del artículo de prueba. ', 3) . '</p>',
    ]);
    $entry->tags()->sync(EntryCategory::resolveNames($tags));

    return $entry;
}

// --- Permisos ---

test('un blogger escribe artículos pero no entra al panel ni a moderación', function () {
    $blogger = userWithPermissions(['blog.escribir']);

    $this->actingAs($blogger)->get('/blog/nuevo')->assertOk();
    $this->actingAs($blogger)->get('/blog/mis-articulos')->assertOk();
    $this->actingAs($blogger)->get('/admin')->assertRedirect(route('public.home'));
    $this->actingAs($blogger)->get('/moderacion/reportes')->assertForbidden();

    $this->actingAs($blogger)->post('/blog', entryPayload(['Boulder']))->assertSessionHasNoErrors();
    expect(Entry::where('user_id', $blogger->id)->count())->toBe(1);

    $this->actingAs($blogger)->get('/')
        ->assertSee(route('blog.mine'), false)
        ->assertDontSee(route('admin.panel'), false)
        ->assertDontSee(route('moderation.reports'), false);
});

test('sin blog.escribir no se escribe, aunque sea moderador', function () {
    $this->get('/blog/nuevo')->assertRedirect(route('login'));

    $moderator = User::factory()->moderator()->create();
    $this->actingAs($moderator)->get('/blog/nuevo')->assertForbidden();
    $this->actingAs($moderator)->post('/blog', entryPayload(['Boulder']))->assertForbidden();
    expect(Entry::count())->toBe(0);
});

test('el autor edita lo suyo; lo ajeno solo con blog.editar-todos', function () {
    $author = userWithPermissions(['blog.escribir']);
    $other = userWithPermissions(['blog.escribir']);
    $editor = userWithPermissions(['blog.escribir', 'blog.editar-todos']);
    $entry = makeEntry($author, ['boulder']);

    $this->actingAs($other)->get("/blog/{$entry->id}/editar")->assertForbidden();
    $this->actingAs($other)->delete("/blog/{$entry->id}")->assertForbidden();
    $this->actingAs($author)->get("/blog/{$entry->id}/editar")->assertOk();

    $this->actingAs($editor)->put("/blog/{$entry->id}", entryPayload(['hielo'], ['title' => 'Editado', 'image' => null]))
        ->assertRedirect(route('public.entry', $entry->id));
    expect($entry->fresh()->title)->toBe('Editado')
        ->and($entry->fresh()->tags->pluck('category_name')->all())->toBe(['hielo']);

    $this->actingAs($editor)->delete("/blog/{$entry->id}")->assertRedirect(route('blog.mine'));
    expect(Entry::count())->toBe(0);
});

test('"Mis artículos" muestra solo los propios; "Todos" pide blog.editar-todos', function () {
    $author = userWithPermissions(['blog.escribir']);
    $other = userWithPermissions(['blog.escribir']);
    makeEntry($author);
    makeEntry($other);

    $this->actingAs($author)->get('/blog/mis-articulos?autor=todos')
        ->assertSee("Artículo de {$author->username}")
        ->assertDontSee("Artículo de {$other->username}");

    $this->actingAs(User::factory()->superuser()->create())->get('/blog/mis-articulos?autor=todos')
        ->assertSee("Artículo de {$author->username}")
        ->assertSee("Artículo de {$other->username}");
});

test('el contenido del artículo se sanea al guardar', function () {
    $blogger = userWithPermissions(['blog.escribir']);

    $this->actingAs($blogger)->post('/blog', entryPayload(['boulder'], [
        'description' => '<p>' . str_repeat('Texto largo del artículo. ', 3) . '</p><script>alert(1)</script>',
    ]));

    expect(Entry::first()->description)->not->toContain('<script>');
});

// --- Etiquetas ---

test('las etiquetas se normalizan: misma etiqueta sin importar mayúsculas, tildes ni espacios', function () {
    $blogger = userWithPermissions(['blog.escribir']);

    $this->actingAs($blogger)->post('/blog', entryPayload(['Escalada Deportiva', 'escalada  deportíva', 'Nueva']))
        ->assertSessionHasNoErrors();

    expect(EntryCategory::orderBy('category_name')->pluck('category_name')->all())->toBe(['escalada deportiva', 'nueva'])
        ->and(Entry::first()->tags)->toHaveCount(2);
});

test('una etiqueta que ya existe se reutiliza en vez de crearse', function () {
    $blogger = userWithPermissions(['blog.escribir']);
    $existing = EntryCategory::create(['category_name' => 'boulder']);

    $this->actingAs($blogger)->post('/blog', entryPayload(['BOULDER', 'Bóulder']))->assertSessionHasNoErrors();

    expect(EntryCategory::count())->toBe(1)
        ->and(Entry::first()->tags->pluck('id')->all())->toBe([$existing->id]);
});

test('sin JS las etiquetas llegan como texto separado por comas', function () {
    $blogger = userWithPermissions(['blog.escribir']);

    $this->actingAs($blogger)->post('/blog', entryPayload('hielo, Multilargos ,  '))->assertSessionHasNoErrors();

    expect(Entry::first()->tags->pluck('category_name')->sort()->values()->all())->toBe(['hielo', 'multilargos']);
});

test('valida cantidad y contenido de las etiquetas', function () {
    $blogger = userWithPermissions(['blog.escribir']);

    $this->actingAs($blogger)->post('/blog', entryPayload([]))->assertSessionHasErrors('entry.tags');
    $this->actingAs($blogger)->post('/blog', entryPayload(['!!!']))->assertSessionHasErrors('entry.tags.0');
    $this->actingAs($blogger)->post('/blog', entryPayload(array_map(fn ($i) => "tag {$i}", range(1, 9))))
        ->assertSessionHasErrors('entry.tags');
    expect(Entry::count())->toBe(0);
});

test('las sugerencias traen la existente y las parecidas', function () {
    $blogger = userWithPermissions(['blog.escribir']);
    EntryCategory::create(['category_name' => 'boulder']);
    EntryCategory::create(['category_name' => 'escalada deportiva']);

    $exact = $this->actingAs($blogger)->getJson('/blog/etiquetas/sugerir?q=Bóulder')->assertOk()->json();
    expect($exact['exact']['name'])->toBe('boulder')
        ->and($exact['similar'])->toBe([]);

    $plural = $this->actingAs($blogger)->getJson('/blog/etiquetas/sugerir?q=boulders')->json();
    expect($plural['exact'])->toBeNull()
        ->and(collect($plural['similar'])->pluck('name')->all())->toBe(['boulder']);

    $typo = $this->actingAs($blogger)->getJson('/blog/etiquetas/sugerir?q=escalada deportiba')->json();
    expect(collect($typo['similar'])->pluck('name')->all())->toBe(['escalada deportiva']);

    $partial = $this->actingAs($blogger)->getJson('/blog/etiquetas/sugerir?q=depor')->json();
    expect(collect($partial['matches'])->pluck('name')->all())->toBe(['escalada deportiva']);

    $this->actingAs(User::factory()->create())->getJson('/blog/etiquetas/sugerir?q=b')->assertForbidden();
});

test('al eliminar un artículo sus etiquetas quedan en el pool', function () {
    $blogger = userWithPermissions(['blog.escribir']);
    $entry = makeEntry($blogger, ['boulder']);

    $this->actingAs($blogger)->delete("/blog/{$entry->id}");

    expect(EntryCategory::where('slug', 'boulder')->exists())->toBeTrue();
});
