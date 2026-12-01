<?php

namespace App\Providers;

use App\Models\Activity;
use App\Models\Boulder;
use App\Models\ClimbingRoute;
use App\Models\ClimbingType;
use App\Models\Comment;
use App\Models\Entry;
use App\Models\Grade;
use App\Models\GradeSystem;
use App\Models\Spot;
use App\Models\Topo;
use App\Models\TopoLine;
use App\Models\Zone;
use App\Support\CatalogCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Caché de zonas/topos de Activity::subjectUrl (listas del historial): se reinicia en cada petición, job o test
        $this->app->scoped('activity.subject-cache', fn () => new class { public array $zones = []; public array $topos = []; });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Navegación sin recarga (Turbo): si tras un deploy cambian los assets compilados, la próxima visita recarga
        // la página entera en vez de seguir con el JS y el CSS viejos
        Vite::useScriptTagAttributes(['data-turbo-track' => 'reload']);
        Vite::useStyleTagAttributes(['data-turbo-track' => 'reload']);

        // Catálogo en caché (mapa de la portada, filtros de /spots): se vacía cuando cambia algo de lo que muestra
        foreach ([Spot::class, Zone::class, ClimbingRoute::class, Boulder::class, ClimbingType::class] as $model) {
            foreach (['saved', 'deleted', 'restored', 'forceDeleted'] as $event) {
                $model::{$event}(fn () => CatalogCache::forget());
            }
        }

        // Desarrollo: cada relación cargada en un bucle (N+1) queda en el log, sin romper la página
        Model::preventLazyLoading($this->app->isLocal());
        Model::handleLazyLoadingViolationUsing(fn ($model, string $relation) => logger()->warning(
            'Lazy loading (posible N+1): ' . $model::class . '::' . $relation
        ));

        // Búsqueda "contiene" sin distinguir mayúsculas ni tildes ("cajon" encuentra "Cajón"), como hacía la
        // collation de MySQL. En Postgres: unaccent + ILIKE (extensión unaccent, migración enable_unaccent);
        // en SQLite (tests) y MySQL, whereLike ya ignora mayúsculas.
        QueryBuilder::macro('whereSearch', function (string $column, string $term, string $boolean = 'and') {
            /** @var QueryBuilder $this */
            if ($this->getConnection()->getDriverName() === 'pgsql') {
                return $this->whereRaw('unaccent('.$this->getGrammar()->wrap($column).'::text) ILIKE unaccent(?)', ["%{$term}%"], $boolean);
            }

            return $this->whereLike($column, "%{$term}%", false, $boolean);
        });
        QueryBuilder::macro('orWhereSearch', function (string $column, string $term) {
            /** @var QueryBuilder $this */
            return $this->whereSearch($column, $term, 'or');
        });

        Paginator::defaultView('vendor.pagination.custom');

        // Escrituras de la comunidad (crear/editar sectores, zonas, vías): freno a abusos y vandalismo
        RateLimiter::for('community', fn (Request $request) => Limit::perHour(30)->by($request->user()?->id ?: $request->ip()));

        // Comentarios y respuestas: límite propio. Al pasarse se vuelve al formulario con el texto y el aviso
        // (un 429 a pantalla completa haría perder lo escrito)
        RateLimiter::for('comments', fn (Request $request) => Limit::perHour(20)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn () => back()->withInput()->withErrors(
                ['content' => 'Llegaste al límite de comentarios por hora. Inténtalo más tarde.'], 'comments')));

        // Registro: pocas cuentas por IP y hora (frena la creación masiva). Al pasarse vuelve al formulario con el aviso
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(5)
            ->by($request->ip())
            ->response(fn () => back()->withInput($request->except('password', 'password_confirmation'))->withErrors(
                ['auth' => 'Se crearon demasiadas cuentas desde tu conexión. Inténtalo de nuevo en una hora.'])));

        // Formulario de contacto: cada envío es un correo; pocos por IP y hora. Al pasarse vuelve con lo escrito
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(5)
            ->by($request->ip())
            ->response(fn () => redirect(route('public.us') . '#contacto')->withInput()->withErrors(
                ['auth' => 'Enviaste varios mensajes seguidos. Espera un rato antes de escribirnos de nuevo.'])));

        // Reportes: límite propio (no comparte cupo con la edición) para frenar el spam de reportes
        RateLimiter::for('reports', fn (Request $request) => Limit::perHour(10)->by($request->user()?->id ?: $request->ip()));

        // Alias cortos para las relaciones polimórficas: comentarios (commentable_type),
        // registro de actividad (activity_log.subject_type) y reportes (reports.reportable_type;
        // un cambio del historial también se puede reportar)
        Relation::morphMap([
            'spot' => Spot::class,
            'entry' => Entry::class,
            'zone' => Zone::class,
            'route' => ClimbingRoute::class,
            'boulder' => Boulder::class,
            'comment' => Comment::class,
            'activity' => Activity::class,
            'grade' => Grade::class,
            'grade_system' => GradeSystem::class,
            'climbing_type' => ClimbingType::class,
            'topo' => Topo::class,
            'topo_line' => TopoLine::class,
        ]);

        // Con MAIL_ALWAYS_TO (fuera de producción) todos los correos van a esa cuenta (config/mail.php → always_to).
        // El asunto lleva el destinatario original para saber a quién le habría llegado.
        if ($redirectTo = config('mail.always_to')) {
            Event::listen(MessageSending::class, function (MessageSending $event) use ($redirectTo) {
                $message = $event->message;
                $original = collect($message->getTo())->map(fn ($address) => $address->getAddress())->join(', ');

                $message->getHeaders()->remove('Cc');
                $message->getHeaders()->remove('Bcc');
                $message->to($redirectTo);
                $message->subject("[DEV → {$original}] {$message->getSubject()}");
            });
        }
    }
}
