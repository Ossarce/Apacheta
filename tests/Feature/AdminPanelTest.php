<?php

use App\Models\Comment;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

// Panel /admin (superusuario): acceso, usuarios y cambio de rol, comentarios

beforeEach(function () {
    Storage::fake('s3');
    seedClimbingCatalog();
});

function commentOn($spot, ?User $author = null, string $text = 'Buen sector'): Comment
{
    return Comment::create([
        'user_id' => ($author ?? User::factory()->create())->id,
        'comment' => $text,
        'commentable_id' => $spot->id,
        'commentable_type' => 'spot',
    ]);
}

// --- Acceso ---

test('solo el superusuario entra a las secciones nuevas del panel', function () {
    $moderator = User::factory()->moderator()->create();

    foreach (['/admin', '/admin/usuarios', '/admin/comentarios'] as $url) {
        $this->get($url)->assertRedirect(route('public.home'));
        $this->actingAs($moderator)->get($url)->assertRedirect(route('public.home'));
    }

    $superuser = User::factory()->superuser()->create();
    foreach (['/admin', '/admin/usuarios', '/admin/comentarios', "/admin/usuarios/{$moderator->id}"] as $url) {
        $this->actingAs($superuser)->get($url)->assertOk();
    }
});

test('el menú de usuario muestra el acceso al panel solo con permisos de panel', function () {
    $this->actingAs(User::factory()->moderator()->create())->get('/')
        ->assertSee('data-user-menu', false)
        ->assertDontSee(route('admin.panel'), false);
    $this->actingAs(User::factory()->superuser()->create())->get('/')
        ->assertSee(route('admin.panel'), false)
        ->assertSee('Administración');
});

// --- Usuarios ---

test('el listado de usuarios busca por nombre o correo y filtra por rol', function () {
    // Correos fijos: uno aleatorio (faker) puede contener "ana" (mariana@…) y aparecer en la búsqueda por correo
    $superuser = User::factory()->superuser()->create(['username' => 'jefa', 'email' => 'jefa@example.org']);
    User::factory()->create(['username' => 'ana_escala', 'email' => 'ana@example.com']);
    User::factory()->moderator()->create(['username' => 'beto_mod', 'email' => 'beto@example.org']);

    $this->actingAs($superuser)->get('/admin/usuarios?q=ana')
        ->assertOk()->assertSee('ana_escala')->assertDontSee('beto_mod');
    $this->actingAs($superuser)->get('/admin/usuarios?q=example.com')
        ->assertSee('ana_escala');
    $this->actingAs($superuser)->get('/admin/usuarios?rol=' . User::ROLE_MODERATOR)
        ->assertSee('beto_mod')->assertDontSee('ana_escala');
    $this->actingAs($superuser)->get('/admin/usuarios?rol=9')->assertNotFound();
});

test('el superusuario cambia el rol de otro usuario', function () {
    $superuser = User::factory()->superuser()->create();
    $user = User::factory()->create();

    $this->actingAs($superuser)->patch("/admin/usuarios/{$user->id}/rol", ['role' => User::ROLE_MODERATOR])
        ->assertRedirect();

    expect($user->fresh()->isModerator())->toBeTrue();
});

test('nadie cambia su propio rol', function () {
    $superuser = User::factory()->superuser()->create();
    User::factory()->superuser()->create();

    $this->actingAs($superuser)->patch("/admin/usuarios/{$superuser->id}/rol", ['role' => User::ROLE_USER]);

    expect($superuser->fresh()->isSuperuser())->toBeTrue();
});

test('no se degrada al último superusuario (ni desde el panel ni desde el comando)', function () {
    $only = User::factory()->superuser()->create(['email' => 'unico@example.com']);

    expect($only->roleChangeBlocker(User::ROLE_MODERATOR))->not->toBeNull()
        ->and($only->roleChangeBlocker(User::ROLE_SUPERUSER))->toBeNull();

    $this->artisan('user:role', ['email' => 'unico@example.com', 'role' => 'usuario'])->assertFailed();
    expect($only->fresh()->isSuperuser())->toBeTrue();

    // Con otro superusuario sí se puede
    $other = User::factory()->superuser()->create();
    $this->actingAs($other)->patch("/admin/usuarios/{$only->id}/rol", ['role' => User::ROLE_MODERATOR]);
    expect($only->fresh()->isModerator())->toBeTrue();
});

test('un rol que no existe no se acepta', function () {
    $superuser = User::factory()->superuser()->create();
    $user = User::factory()->create();

    $this->actingAs($superuser)->patch("/admin/usuarios/{$user->id}/rol", ['role' => 9])
        ->assertSessionHasErrors('role');

    expect($user->fresh()->role_id)->toBe(User::ROLE_USER);
});

// --- Comentarios ---

test('el listado muestra el texto completo, el autor y los reportes pendientes', function () {
    $superuser = User::factory()->superuser()->create();
    $spot = makeSpot(['name' => 'Cajón del Maipo']);
    $long = str_repeat('muy buena roca ', 9) . 'final del comentario';
    $comment = commentOn($spot, User::factory()->create(['username' => 'autora']), $long);
    Report::create(['user_id' => User::factory()->create()->id, 'reportable_type' => 'comment', 'reportable_id' => $comment->id, 'reason' => 'Spam']);

    $this->actingAs($superuser)->get('/admin/comentarios')
        ->assertOk()
        ->assertSee('final del comentario')
        ->assertSee('autora')
        ->assertSee('Cajón del Maipo')
        ->assertSee('1 reporte pendiente')
        ->assertSee("#comment-{$comment->id}", false);

    $this->actingAs($superuser)->get('/admin/comentarios?estado=reportados')->assertSee('final del comentario');
    $this->actingAs($superuser)->get('/admin/comentarios?tipo=entry')->assertDontSee('final del comentario');
    $this->actingAs($superuser)->get('/admin/comentarios?q=autora')->assertSee('final del comentario');
    $this->actingAs($superuser)->get('/admin/comentarios?estado=otro')->assertNotFound();
});

test('enviar a la papelera desde el panel cierra los reportes y se puede restaurar', function () {
    $superuser = User::factory()->superuser()->create();
    $comment = commentOn(makeSpot(), text: 'Spam');
    $report = Report::create(['user_id' => User::factory()->create()->id, 'reportable_type' => 'comment', 'reportable_id' => $comment->id, 'reason' => 'Spam']);

    $this->actingAs($superuser)->post("/admin/comentarios/{$comment->id}/papelera")->assertRedirect();

    $trashed = Comment::onlyTrashed()->find($comment->id);
    expect($trashed)->not->toBeNull()
        ->and($trashed->deleted_by)->toBe($superuser->id)
        ->and($report->fresh()->isPending())->toBeFalse();

    $this->actingAs($superuser)->get('/admin/comentarios?estado=papelera')->assertSee('Spam');

    $this->actingAs($superuser)->post("/admin/comentarios/{$comment->id}/restaurar")->assertRedirect();
    expect(Comment::find($comment->id))->not->toBeNull()
        ->and(Comment::find($comment->id)->deleted_by)->toBeNull();
});

test('no se restaura una respuesta si su comentario padre sigue en la papelera', function () {
    $superuser = User::factory()->superuser()->create();
    $spot = makeSpot();
    $parent = commentOn($spot);
    $reply = Comment::create(['user_id' => User::factory()->create()->id, 'comment' => 'Respuesta', 'commentable_id' => $spot->id, 'commentable_type' => 'spot', 'parent_id' => $parent->id]);

    $this->actingAs($superuser);
    $reply->delete();
    $parent->delete();

    $this->post("/admin/comentarios/{$reply->id}/restaurar");
    expect(Comment::find($reply->id))->toBeNull();
});

test('un comentario que borró su autor no se restaura desde el panel', function () {
    $superuser = User::factory()->superuser()->create();
    $author = User::factory()->create();
    $comment = commentOn(makeSpot(), $author);

    $this->actingAs($author);
    $comment->delete();

    $this->actingAs($superuser)->post("/admin/comentarios/{$comment->id}/restaurar")->assertNotFound();
});

test('el listado tiene "Editar rol" (con su diálogo) en cada usuario, salvo el propio', function () {
    $superuser = User::factory()->superuser()->create();
    $user = User::factory()->create();

    $this->actingAs($superuser)->get('/admin/usuarios')
        ->assertOk()
        ->assertSee('data-role-dialog', false)
        ->assertSee('data-role-url="' . route('admin.users.role', $user) . '"', false)
        ->assertDontSee(route('admin.users.role', $superuser), false)
        ->assertSee('No puedes cambiar tu propio rol.');

    $this->actingAs($superuser)->from('/admin/usuarios')
        ->patch("/admin/usuarios/{$user->id}/rol", ['role' => User::ROLE_MODERATOR])
        ->assertRedirect('/admin/usuarios');
    expect($user->fresh()->isModerator())->toBeTrue();
});

test('el menú del panel marca la sección actual en el botón móvil', function () {
    $superuser = User::factory()->superuser()->create();

    $this->actingAs($superuser)->get('/admin/usuarios')
        ->assertOk()
        ->assertSee('data-panel-nav-toggle', false)
        ->assertSeeInOrder(['Menú de administración', 'Estás en: Usuarios', 'id="panel-nav-menu"'], false);
});

// --- Escalada de privilegios con permisos delegados ---

function delegatedAdmin(array $permissions): User
{
    $role = App\Models\Role::create(['role' => 'admin-junior']);
    $role->permissions()->createMany(array_map(fn ($p) => ['permission' => $p], $permissions));

    return User::factory()->create(['role_id' => $role->id]);
}

test('quien gestiona usuarios sin ser superusuario no puede nombrar ni tocar superusuarios', function () {
    $admin = delegatedAdmin(['usuarios.gestionar']);
    $target = User::factory()->create();
    $superuser = User::factory()->superuser()->create();
    User::factory()->superuser()->create(); // no es el único

    $this->actingAs($admin)->patch(route('admin.users.role', $target), ['role' => User::ROLE_SUPERUSER]);
    $this->patch(route('admin.users.role', $superuser), ['role' => User::ROLE_USER]);

    expect($target->fresh()->isSuperuser())->toBeFalse()
        ->and($superuser->fresh()->isSuperuser())->toBeTrue();
    $this->get(route('admin.users.index'))->assertDontSee('<option value="' . User::ROLE_SUPERUSER . '">', false);
});

test('no se puede asignar un rol con permisos que uno no tiene', function () {
    $admin = delegatedAdmin(['usuarios.gestionar']);
    $powerful = App\Models\Role::create(['role' => 'poderoso']);
    $powerful->permissions()->create(['permission' => 'roles.gestionar']);
    $target = User::factory()->create();

    $this->actingAs($admin)->patch(route('admin.users.role', $target), ['role' => $powerful->id]);
    expect((int) $target->fresh()->role_id)->not->toBe($powerful->id);

    // Un rol con permisos que sí tiene, se asigna
    $this->patch(route('admin.users.role', $target), ['role' => User::ROLE_MODERATOR]);
    expect((int) $target->fresh()->role_id)->toBe(User::ROLE_USER); // moderador tiene moderacion.gestionar, que no tiene
});

test('quien gestiona roles no puede editar el suyo ni dar permisos que no tiene', function () {
    $admin = delegatedAdmin(['roles.gestionar']);
    $ownRole = App\Models\Role::find($admin->role_id);

    $this->actingAs($admin)->put(route('admin.roles.update', $ownRole), ['role' => 'admin-junior', 'permissions' => ['roles.gestionar', 'usuarios.gestionar']]);
    expect($ownRole->fresh()->permissionKeys())->toBe(['roles.gestionar']);

    $this->post(route('admin.roles.store'), ['role' => 'nuevo', 'permissions' => ['usuarios.gestionar']]);
    expect(App\Models\Role::where('role', 'nuevo')->exists())->toBeFalse();

    $this->post(route('admin.roles.store'), ['role' => 'otro', 'permissions' => ['roles.gestionar']]);
    expect(App\Models\Role::where('role', 'otro')->exists())->toBeTrue();
});

test('un superusuario sigue pudiendo asignar cualquier rol', function () {
    $superuser = User::factory()->superuser()->create();
    $target = User::factory()->create();

    $this->actingAs($superuser)->patch(route('admin.users.role', $target), ['role' => User::ROLE_SUPERUSER]);
    expect($target->fresh()->isSuperuser())->toBeTrue();
});
