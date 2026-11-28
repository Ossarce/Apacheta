<?php

use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\ClimbingTypeController as AdminClimbingTypeController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EntryCategoryController as AdminTagController;
use App\Http\Controllers\Admin\GradeController as AdminGradeController;
use App\Http\Controllers\Admin\GradeSystemController as AdminGradeSystemController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Blog\EntryController as BlogEntryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\Community\ActivityController;
use App\Http\Controllers\Community\ClimbEditController;
use App\Http\Controllers\Community\ModerationController;
use App\Http\Controllers\Community\ReportController;
use App\Http\Controllers\Community\SpotEditController;
use App\Http\Controllers\Community\TopoController;
use App\Http\Controllers\Community\TopoLineController;
use App\Http\Controllers\Community\ZoneEditController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

// Rutas Públicas
Route::get('/', [PublicPageController::class, 'home'])->name('public.home');
Route::get('nosotros', [PublicPageController::class, 'us'])->name('public.us');
Route::get('blog', [PublicPageController::class, 'blog'])->name('public.blog');
Route::get('entry/{id}', [PublicPageController::class, 'entry'])->name('public.entry');
Route::get('contact', [PublicPageController::class, 'contact'])->name('public.contact');
Route::post('contact', [PublicPageController::class, 'submit'])->name('public.submit')->middleware('throttle:contact');
Route::get('spots', [PublicPageController::class, 'spots'])->name('public.spots');
Route::get('spots/{id}', [PublicPageController::class, 'spot'])->name('public.spot')->middleware('previousUrl')->whereNumber('id');
// scopeBindings: la zona debe pertenecer al sector (si no, 404)
Route::get('spots/{spot}/zone/{zone}', [PublicPageController::class, 'zone'])->name('public.zone')->scopeBindings()->whereNumber(['spot', 'zone']);

// Escribir en el blog: permisos del grupo "Blog" (EntryPolicy), sin acceso a /admin ni /moderacion.
// Así un rol "blogger" solo publica artículos, y a otros roles se les puede quitar desde /admin/roles.
Route::prefix('blog')->name('blog.')->middleware('auth')->group(function () {
    Route::get('mis-articulos', [BlogEntryController::class, 'mine'])->name('mine');
    Route::get('nuevo', [BlogEntryController::class, 'create'])->name('create');
    Route::post('/', [BlogEntryController::class, 'store'])->name('store');
    // Autocompletado del campo de etiquetas (pool existente + "¿quisiste decir…?")
    Route::get('etiquetas/sugerir', [BlogEntryController::class, 'suggestTags'])->name('tags.suggest');
    Route::get('{entry}/editar', [BlogEntryController::class, 'edit'])->name('edit')->whereNumber('entry');
    Route::put('{entry}', [BlogEntryController::class, 'update'])->name('update')->whereNumber('entry');
    Route::delete('{entry}', [BlogEntryController::class, 'destroy'])->name('destroy')->whereNumber('entry');
});

// Historial de cambios (público: transparencia de la edición comunitaria)
Route::get('spots/{spot}/historial', [ActivityController::class, 'spot'])->name('spots.history')->whereNumber('spot');
Route::get('actividad', [ActivityController::class, 'index'])->name('activity.index');
Route::get('profile/{id}/aportes', [ActivityController::class, 'user'])->name('profile.contributions')->whereNumber('id');

// Edición comunitaria: usuarios con correo verificado (o moderación). Eliminar → moderadores (policies).
// Las escrituras tienen límite por hora (throttle:community, AppServiceProvider).
Route::middleware(['auth', 'verified.member'])->group(function () {
    Route::get('spots/nuevo', [SpotEditController::class, 'create'])->name('spots.community.create');
    Route::get('spots/{spot}/editar', [SpotEditController::class, 'edit'])->name('spots.community.edit')->whereNumber('spot');
    Route::get('spots/{spot}/zonas/nueva', [ZoneEditController::class, 'create'])->name('zones.community.create')->whereNumber('spot');

    Route::scopeBindings()->whereNumber(['spot', 'zone'])->group(function () {
        Route::get('spots/{spot}/zone/{zone}/editar', [ZoneEditController::class, 'edit'])->name('zones.community.edit');
        Route::get('spots/{spot}/zone/{zone}/vias/nueva', [ClimbEditController::class, 'create'])->name('climbs.community.create');
        Route::get('spots/{spot}/zone/{zone}/vias/{climb}/editar', [ClimbEditController::class, 'edit'])->name('climbs.community.edit')->whereNumber('climb');

        // Topo: subir una foto limpia y dibujar las líneas encima (editor)
        Route::get('spots/{spot}/zone/{zone}/topos/nuevo', [TopoController::class, 'create'])->name('topos.community.create');
        Route::get('spots/{spot}/zone/{zone}/topos/{topo}/editar', [TopoController::class, 'edit'])->name('topos.community.edit')->whereNumber('topo');
    });

    Route::middleware('throttle:community')->group(function () {
        Route::post('spots/nuevo', [SpotEditController::class, 'store'])->name('spots.community.store');
        Route::put('spots/{spot}/editar', [SpotEditController::class, 'update'])->name('spots.community.update')->whereNumber('spot');
        Route::delete('spots/{spot}', [SpotEditController::class, 'destroy'])->name('spots.community.destroy')->whereNumber('spot');
        Route::post('spots/{spot}/zonas/nueva', [ZoneEditController::class, 'store'])->name('zones.community.store')->whereNumber('spot');

        Route::scopeBindings()->whereNumber(['spot', 'zone'])->group(function () {
            Route::put('spots/{spot}/zone/{zone}/editar', [ZoneEditController::class, 'update'])->name('zones.community.update');
            Route::delete('spots/{spot}/zone/{zone}', [ZoneEditController::class, 'destroy'])->name('zones.community.destroy');
            Route::post('spots/{spot}/zone/{zone}/vias/nueva', [ClimbEditController::class, 'store'])->name('climbs.community.store');
            Route::put('spots/{spot}/zone/{zone}/vias/{climb}', [ClimbEditController::class, 'update'])->name('climbs.community.update');
            Route::delete('spots/{spot}/zone/{zone}/vias/{climb}', [ClimbEditController::class, 'destroy'])->name('climbs.community.destroy');
            // Alta rápida de una vía desde el editor del topo (JSON)
            Route::post('spots/{spot}/zone/{zone}/vias/rapida', [ClimbEditController::class, 'quickStore'])->name('climbs.community.quick');
            // Datos de una vía desde el editor del topo (JSON)
            Route::put('spots/{spot}/zone/{zone}/vias/{climb}/rapida', [ClimbEditController::class, 'quickUpdate'])->name('climbs.community.quick-update')->whereNumber('climb');

            Route::post('spots/{spot}/zone/{zone}/topos', [TopoController::class, 'store'])->name('topos.community.store');
            Route::whereNumber('topo')->group(function () {
                Route::put('spots/{spot}/zone/{zone}/topos/{topo}', [TopoController::class, 'update'])->name('topos.community.update');
                Route::delete('spots/{spot}/zone/{zone}/topos/{topo}', [TopoController::class, 'destroy'])->name('topos.community.destroy');
                // Subir o bajar la foto en el orden de la zona («Editar zona» → Fotos del topo)
                Route::patch('spots/{spot}/zone/{zone}/topos/{topo}/orden', [TopoController::class, 'move'])->name('topos.community.move');
                // Guardar todas las líneas del topo de una vez (JSON, editor)
                Route::put('spots/{spot}/zone/{zone}/topos/{topo}/lineas', [TopoLineController::class, 'sync'])->name('topos.community.lines');
            });
        });

        Route::post('actividad/{activity}/revertir', [ActivityController::class, 'revert'])->name('activity.revert')->whereNumber('activity');
        Route::post('profile/{id}/aportes/revertir', [ActivityController::class, 'revertUser'])->name('profile.contributions.revert')->whereNumber('id');
    });

    // Reportar contenido (sector, zona, vía, boulder, comentario, entrada o cambio del historial): límite propio
    Route::post('reportes/{type}/{id}', [ReportController::class, 'store'])->name('reports.store')
        ->whereIn('type', array_keys(App\Models\Report::SUBJECT_LABELS))->whereNumber('id')
        ->middleware('throttle:reports');
});

// Moderación: permiso moderacion.gestionar (reportes agrupados y papelera)
Route::prefix('moderacion')->name('moderation.')->middleware(['auth', 'moderator'])->group(function () {
    Route::redirect('/', '/moderacion/reportes')->name('index');
    Route::get('reportes', [ModerationController::class, 'reports'])->name('reports');
    Route::patch('reportes/{type}/{id}', [ModerationController::class, 'close'])->name('reports.close')
        ->whereIn('type', array_keys(App\Models\Report::SUBJECT_LABELS))->whereNumber('id');
    Route::post('reportes/{type}/{id}/papelera', [ModerationController::class, 'trashSubject'])->name('reports.trash')
        ->whereIn('type', App\Models\Report::TRASHABLE)->whereNumber('id');
    // Artículo del blog reportado: no tiene papelera, se elimina (EntryPolicy deja a moderación)
    Route::delete('reportes/articulo/{entry}', [ModerationController::class, 'deleteEntry'])->name('reports.entry.delete')->whereNumber('entry');
    Route::post('reportes/cambio/{activity}/revertir', [ModerationController::class, 'revertActivity'])->name('reports.revert')->whereNumber('activity');
    Route::post('reportes/{report}/reabrir', [ModerationController::class, 'reopen'])->name('reports.reopen')->whereNumber('report');

    Route::get('papelera', [ModerationController::class, 'trash'])->name('trash');
    Route::post('papelera/{type}/{id}/restaurar', [ModerationController::class, 'restore'])->name('trash.restore')
        ->whereIn('type', array_keys(ModerationController::TRASH_TYPES))->whereNumber('id');
});

// Rutas Comentarios
Route::prefix('comments')->middleware('auth')->group(function () {
    // Route::post('entry/{entryID}', [CommentController::class, 'storeEntryComment'])->name('comment.store.entry');
    Route::post('spots/{spotId}', [CommentController::class, 'storeSpotComment'])->name('comment.store.spot')->middleware('throttle:comments');
    // Route::post('spots/{spotId}/zone/{zoneId}', [CommentController::class, 'storeZoneComment'])->name('comment.store.zone');
    Route::post('replies/{commentId}', [CommentController::class, 'storeReplyComment'])->name('comment.store.reply')->middleware('throttle:comments');

    // Route::put('{commentId}', [CommentController::class, 'updateComment'])->name('comment.update');

    Route::delete('{commentId}', [CommentController::class, 'deleteComment'])->name('comment.delete');
});

// Rutas AJAX
Route::post('/spots/{id}/like', [LikeController::class, 'toggleLikeSpot'])->name('spots.like');

Route::get('/profile/{id}', [ProfileController::class, 'index'])->name('profile.index');
Route::middleware('auth')->group(function () {
    Route::get('/profile/{id}/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/{id}', [ProfileController::class, 'update'])->name('profile.update');
});

// Panel /admin: acceso con cualquier permiso de panel (middleware admin, User::hasPanelAccess);
// cada sección pide su permiso del catálogo (config/permissions.php). Los sectores ya no se
// gestionan aquí (la edición comunitaria y la papelera de moderación los cubren), y el blog se
// escribe en /blog (permisos propios); aquí solo se cura el pool de etiquetas.
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', DashboardController::class)->name('panel');

    Route::middleware('permission:usuarios.gestionar')->group(function () {
        Route::get('usuarios', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('usuarios/{user}', [AdminUserController::class, 'show'])->name('users.show')->whereNumber('user');
        Route::patch('usuarios/{user}/rol', [AdminUserController::class, 'updateRole'])->name('users.role')->whereNumber('user');
    });

    Route::middleware('permission:roles.gestionar')->group(function () {
        Route::get('roles', [AdminRoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [AdminRoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}', [AdminRoleController::class, 'update'])->name('roles.update')->whereNumber('role');
        Route::delete('roles/{role}', [AdminRoleController::class, 'destroy'])->name('roles.destroy')->whereNumber('role');
    });

    Route::middleware('permission:etiquetas-blog.gestionar')->group(function () {
        Route::get('etiquetas-blog', [AdminTagController::class, 'index'])->name('tags.index');
        Route::put('etiquetas-blog/{tag}', [AdminTagController::class, 'update'])->name('tags.update')->whereNumber('tag');
        Route::post('etiquetas-blog/{tag}/fusionar', [AdminTagController::class, 'merge'])->name('tags.merge')->whereNumber('tag');
        Route::delete('etiquetas-blog/{tag}', [AdminTagController::class, 'destroy'])->name('tags.destroy')->whereNumber('tag');
    });

    Route::middleware('permission:catalogos.gestionar')->group(function () {
        Route::get('tipos-de-escalada', [AdminClimbingTypeController::class, 'index'])->name('climbing-types.index');
        Route::post('tipos-de-escalada', [AdminClimbingTypeController::class, 'store'])->name('climbing-types.store');
        Route::put('tipos-de-escalada/{climbingType}', [AdminClimbingTypeController::class, 'update'])->name('climbing-types.update')->whereNumber('climbingType');
        Route::delete('tipos-de-escalada/{climbingType}', [AdminClimbingTypeController::class, 'destroy'])->name('climbing-types.destroy')->whereNumber('climbingType');
        Route::post('tipos-de-escalada/{id}/restaurar', [AdminClimbingTypeController::class, 'restore'])->name('climbing-types.restore')->whereNumber('id');

        Route::get('grados', [AdminGradeController::class, 'index'])->name('grades.index');
        Route::post('grados', [AdminGradeController::class, 'store'])->name('grades.store');
        Route::put('grados/{grade}', [AdminGradeController::class, 'update'])->name('grades.update')->whereNumber('grade');
        Route::delete('grados/{grade}', [AdminGradeController::class, 'destroy'])->name('grades.destroy')->whereNumber('grade');
        Route::post('grados/{id}/restaurar', [AdminGradeController::class, 'restore'])->name('grades.restore')->whereNumber('id');

        Route::get('sistemas-de-graduacion', [AdminGradeSystemController::class, 'index'])->name('grade-systems.index');
        Route::post('sistemas-de-graduacion', [AdminGradeSystemController::class, 'store'])->name('grade-systems.store');
        Route::put('sistemas-de-graduacion/{gradeSystem}', [AdminGradeSystemController::class, 'update'])->name('grade-systems.update')->whereNumber('gradeSystem');
        Route::delete('sistemas-de-graduacion/{gradeSystem}', [AdminGradeSystemController::class, 'destroy'])->name('grade-systems.destroy')->whereNumber('gradeSystem');
        Route::post('sistemas-de-graduacion/{id}/restaurar', [AdminGradeSystemController::class, 'restore'])->name('grade-systems.restore')->whereNumber('id');
    });

    Route::get('actividad', AdminActivityController::class)->name('activity.index')->middleware('permission:actividad.ver');

    Route::middleware('permission:comentarios.gestionar')->group(function () {
        Route::get('comentarios', [AdminCommentController::class, 'index'])->name('comments.index');
        Route::post('comentarios/{comment}/papelera', [AdminCommentController::class, 'trash'])->name('comments.trash')->whereNumber('comment');
        Route::post('comentarios/{id}/restaurar', [AdminCommentController::class, 'restore'])->name('comments.restore')->whereNumber('id');
    });

    // La bandeja de reportes vive en /moderacion (permiso moderacion.gestionar)
    Route::redirect('reportes', '/moderacion/reportes');
});




require __DIR__.'/auth.php';
