<?php

namespace App\Http\Controllers;

use App\Jobs\SendMail;
use App\Support\CatalogCache;
use App\Mail\ContactMailable;
use App\Models\Activity;
use App\Models\Boulder;
use App\Models\ClimbingRoute;
use App\Models\ClimbingType;
use App\Models\Entry;
use App\Models\EntryCategory;
use App\Models\Favorite;
use App\Models\Spot;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PublicPageController extends Controller
{
    // Motivos del formulario de contacto: value del <select> (llega tal cual al asunto del correo) => etiqueta
    public const CONTACT_PURPOSES = [
        'Ser Colaborador' => 'Quiero colaborar',
        'Consulta General' => 'Consulta general',
        'Error en un sector' => 'Encontré un error en un sector',
        'Otra' => 'Otra',
    ];

    public function home() {
        // Mismas relaciones que /spots: la card (spotslisting) usa el tipo, las zonas y los conteos
        $withCounts = [
            'climbingType',
            'zones' => fn($q) => $q->withCount(['climbingRoutes', 'boulders']),
        ];

        $spots = Spot::with([...$withCounts, 'user'])->latest()->take(3)->get();

        // Mapa: solo lo que usa el popup (nombre, tipo, conteo). Antes se cargaban y serializaban
        // todas las vías y boulders de cada zona solo para contarlos
        // En caché: se calcula con todos los sectores en cada visita a la portada (App\Support\CatalogCache)
        $clusterSpots = collect(CatalogCache::remember(CatalogCache::HOME_MAP, fn () => Spot::with($withCounts)
            ->select('id', 'name', 'climbing_type_id', 'latitude', 'longitude')
            ->get()
            ->map(fn(Spot $spot) => [
                'name' => $spot->name,
                'latitude' => (float) $spot->latitude,
                'longitude' => (float) $spot->longitude,
                'url' => route('public.spot', $spot->id),
                'climbingTypeName' => $spot->climbingType?->name,
                'region' => $spot->shortRegion(),
                'lines' => $spot->linesSummary(), // mismo texto que las cards (también Mixta y Tradicional)
            ])
            ->all()));

        $userId = Auth::id();
        $userFavorites = [];
        if($userId !== null) {
            $user = User::with('favorites')->find($userId);
            $userFavorites = $user->favorites->pluck('spot_id')->toArray();
        }

        $entries = Entry::with(['user', 'tags'])->latest()->take(2)->get();

        // Rango de grados de cada card, en el sistema preferido del usuario si eligió uno
        $gradeRanges = Spot::gradeRangesFor($spots, Auth::user());
        // Quién lo actualizó y cuándo: lo comunitario se ve, no solo se dice
        $lastEdits = Spot::lastEditsFor($spots);

        return view('public.home', compact('spots', 'entries', 'userFavorites', 'clusterSpots', 'gradeRanges', 'lastEdits'));
    }

    public function spots(Request $request) {
        $query = Spot::with([
            'climbingType',
            'user', // "Agregado por" en las cards de sectores anteriores al historial
            'zones' => fn($q) => $q->withCount(['climbingRoutes', 'boulders']),
        ]);

        $search = trim((string) $request->query('q', ''));
        if($search !== '') {
            $query->where(fn($q) => $q
                ->whereSearch('name', $search)
                ->orWhereSearch('region', $search)
                ->orWhereSearch('description', $search));
        }

        $types = array_filter((array) $request->query('types', []), 'is_numeric');
        if($types) {
            $query->whereIn('climbing_type_id', $types);
        }

        $access = array_intersect((array) $request->query('access', []), ['bus', 'car', 'bike']);
        if($access) {
            $query->where(function($q) use ($access) {
                foreach($access as $column) {
                    $q->orWhere($column, '1');
                }
            });
        }

        $regions = array_filter((array) $request->query('regions', []));
        if($regions) {
            $query->whereIn('region', $regions);
        }

        $spots = $query->latest()->paginate(6)->withQueryString();

        $userId = Auth::id();
        $userFavorites = [];
        if($userId !== null) {
            $user = User::with('favorites')->find($userId);
            $userFavorites = $user->favorites->pluck('spot_id')->toArray();
        }

        $gradeRanges = Spot::gradeRangesFor($spots, Auth::user());
        $lastEdits = Spot::lastEditsFor($spots);

        if($request->ajax()) {
            return response()->json([
                'html' => view('public.spotsresults', compact('spots', 'userFavorites', 'gradeRanges', 'lastEdits'))->render(),
                'total' => $spots->total(),
            ]);
        }

        // Filtros y total general (el lead no cambia con los filtros de la URL): en caché, cambian poco
        ['regions' => $regions, 'climbingTypes' => $climbingTypes, 'totalSpots' => $totalSpots] =
            CatalogCache::remember(CatalogCache::SPOTS_FILTERS, fn () => [
                'regions' => Spot::query()->whereNotNull('region')->where('region', '!=', '')->distinct()->orderBy('region')->pluck('region'),
                'climbingTypes' => ClimbingType::whereHas('spots')->orderBy('name')->get(),
                'totalSpots' => Spot::count(),
            ]);

        return view('public.spots', compact('spots', 'userFavorites', 'regions', 'climbingTypes', 'totalSpots', 'gradeRanges', 'lastEdits'));
    }

    public function spot(string $id) {
        $spot = Spot::with([
            'climbingType',
            'user', // "Agregado por" del pie cuando el sector es anterior al historial
            'zones' => fn($q) => $q->withCount(['climbingRoutes', 'boulders'])->orderBy('name'),
            'zones.coverTopo', // portada de cada zona: la primera foto de su topo
        ])->findOrFail($id);

        // Comentarios raíz (los más nuevos primero) con sus respuestas
        $comments = $spot->comments()->whereNull('parent_id')->latest()
            ->with(['user.profile', 'replies.user.profile'])->get();

        $totalRoutes = $spot->zones->sum('climbing_routes_count');
        $totalBoulders = $spot->zones->sum('boulders_count');

        $userId = Auth::id();
        $isFavorite = $userId ? Favorite::where('user_id', $userId)->where('spot_id', $spot->id)->exists() : false;

        $title = $spot->name;

        // Rango de grados por disciplina (['route' => '5.8–5.9', 'boulder' => …]), como en las cards
        $gradeRanges = Spot::gradeRangesFor([$spot], Auth::user())[$spot->id] ?? [];

        // Pie "Última edición por …" (edición comunitaria)
        $lastActivity = Activity::public()->where('spot_id', $spot->id)->with('user')->latest('id')->first();

        return view('public.spot', compact('spot', 'isFavorite', 'totalRoutes', 'totalBoulders', 'comments', 'title', 'lastActivity', 'gradeRanges'));
    }

    // La ruta usa scopeBindings: la zona siempre pertenece al sector
    public function zone(Spot $spot, Zone $zone) {
        $spot->load('climbingType');
        $isBoulder = $spot->climbingType?->name === 'Boulder';

        // Vías o boulders según el tipo del sector, por número de línea (sin línea al final) y nombre
        $climbs = ($isBoulder ? $zone->boulders() : $zone->climbingRoutes())
            ->with(['grade.system', 'setter'])
            ->orderByRaw('line IS NULL, line')
            ->orderBy('name')
            ->get();

        // Filtros de grado (initClimbList en app.js): distribución por banda y grados presentes para el rango
        $discipline = $isBoulder ? 'boulder' : 'route';
        $gradeBands = $this->gradeBands($climbs, $discipline);
        $gradeSteps = $climbs->pluck('grade')->filter()
            ->groupBy('difficulty')->sortKeys()
            ->map(fn ($grades) => $grades->map(fn ($grade) => $grade->displayFor(Auth::user())['label'])->unique()->implode(' / '));

        $otherZones = $spot->zones()->whereKeyNot($zone->id)->orderBy('name')->get(['id', 'spot_id', 'name']);

        // Topo: fotos de la zona con las líneas de sus vías/boulders. Las de vías en la papelera no se dibujan:
        // climbable() es withTrashed (historial) y whereHasMorph hereda esa condición, así que se excluyen aquí
        $climbClass = $isBoulder ? Boulder::class : ClimbingRoute::class;
        $topos = $zone->topos()
            ->with(['lines' => fn ($q) => $q
                ->whereHasMorph('climbable', [$climbClass], fn ($climb) => $climb->withoutTrashed())
                ->with('climbable.grade.system')
                ->orderBy('id')])
            ->get();

        // Con topo, cada vía se edita en el editor: en la foto donde tiene su línea o, si no tiene, en la primera
        $climbTopo = $topos->flatMap(fn ($topo) => $topo->lines->map(fn ($line) => [$line->climbable_id, $topo->id]))
            ->reverse()->mapWithKeys(fn ($pair) => [$pair[0] => $pair[1]]); // la primera foto gana si está en varias

        $title = "{$zone->name} · {$spot->name}";

        $lastActivity = Activity::public()->where('spot_id', $spot->id)->with('user')->latest('id')->first();

        return view('public.zone', compact('spot', 'zone', 'climbs', 'isBoulder', 'otherZones', 'title', 'lastActivity', 'gradeBands', 'gradeSteps', 'topos', 'climbTopo'));
    }

    /**
     * Cuántas vías/boulders hay en cada banda de dificultad (config/grades.php), más "sin grado".
     * Cada banda lleva su rango [desde, hasta) de dificultad para filtrar en el cliente.
     */
    private function gradeBands($climbs, string $discipline): array
    {
        $starts = ['easy' => 0] + config("grades.bands.{$discipline}", []);
        $keys = array_keys($starts);
        $bands = [];
        foreach ($keys as $i => $key) {
            $bands[$key] = [
                'label' => config("grades.band_labels.{$key}"),
                'from' => $starts[$key],
                'to' => isset($keys[$i + 1]) ? $starts[$keys[$i + 1]] : null,
                'count' => $climbs->filter(fn ($climb) => $climb->grade?->band() === $key)->count(),
            ];
        }
        $bands['none'] = ['label' => 'Sin grado', 'from' => null, 'to' => null, 'count' => $climbs->whereNull('grade_id')->count()];

        return $bands;
    }

    public function blog(Request $request) {
        // Etiquetas con artículos, para el filtro (una a la vez: ?etiqueta={id})
        $tags = EntryCategory::whereHas('entries')->withCount('entries')->orderBy('category_name')->get();
        $activeTag = $tags->firstWhere('id', (int) $request->query('etiqueta')); // valores inválidos → todas

        $entries = Entry::with(['user', 'tags'])
            ->when($activeTag, fn($q) => $q->whereHas('tags', fn($t) => $t->whereKey($activeTag->id)))
            ->latest()
            ->paginate(6)
            ->withQueryString();

        // Filtro sin recargar (initBlogTags en app.js)
        if($request->ajax()) {
            return response()->json([
                'html' => view('public.blogresults', compact('entries', 'activeTag'))->render(),
                'total' => $entries->total(),
                'status' => $this->blogStatus($entries->total(), $activeTag),
            ]);
        }

        $status = $this->blogStatus($entries->total(), $activeTag);

        return view('public.blog', compact('entries', 'tags', 'activeTag', 'status'));
    }

    // "6 artículos" / "1 artículo con la etiqueta Nudos"
    private function blogStatus(int $total, ?EntryCategory $tag): string {
        $text = $total === 1 ? '1 artículo' : "{$total} artículos";

        return $tag ? "{$text} con la etiqueta {$tag->category_name}" : $text;
    }

    public function entry(string $id) {
        $entry = Entry::with(['user.profile', 'tags'])->findOrFail($id);

        // "Sigue leyendo": hasta 2 entradas que compartan etiqueta; si no hay, las más recientes
        $tagIds = $entry->tags->pluck('id');
        $related = Entry::with(['user', 'tags'])->whereKeyNot($entry->id)
            ->whereHas('tags', fn($q) => $q->whereIn('entry_categories.id', $tagIds))
            ->latest()->take(2)->get();
        if($related->count() < 2) {
            $related = $related->concat(
                Entry::with(['user', 'tags'])->whereKeyNot($entry->id)
                    ->whereNotIn('id', $related->pluck('id'))
                    ->latest()->take(2 - $related->count())->get()
            );
        }

        // Minutos de lectura (~200 palabras por minuto)
        // \s no incluye el espacio duro (U+00A0) de Quill: sin él, un texto pegado contaba como pocas palabras
        $readingMinutes = max(1, (int) ceil(count(preg_split('/[\s\x{00A0}]+/u', trim(strip_tags($entry->description)), -1, PREG_SPLIT_NO_EMPTY)) / 200));

        $title = $entry->title;

        return view('public.entry', compact('entry', 'related', 'readingMinutes', 'title'));
    }

    public function contact() {

        // El formulario vive en Nosotros; se mantiene la URL vieja funcionando
        return redirect(route('public.us') . '#contacto');
    }

    public function submit(Request $request) {
        $thanks = '¡Gracias por escribirnos! Te responderemos a la brevedad.';

        // Trampa para bots: un campo oculto que una persona no ve ni llena. Si viene lleno, se finge el envío
        if ($request->filled('contact.website')) {
            return redirect(route('public.us') . '#contacto')->with('status', $thanks);
        }

        $request->validate([
            'contact.name' => 'required|string|max:100',
            'contact.email' => 'required|email|max:255',
            'contact.purpose' => ['required', Rule::in(array_keys(self::CONTACT_PURPOSES))],
            'contact.message' => 'required|string|max:3000',
        ]);

        $contactData = $request->only('contact.name', 'contact.email', 'contact.purpose', 'contact.message')['contact'];
        SendMail::dispatch(new ContactMailable($contactData), config('mail.contact_to'));

        // Aviso dentro del formulario (<x-form-card> lee session('status'))
        return redirect(route('public.us') . '#contacto')->with('status', $thanks);
    }

    public function us() {
        return view('public.us');
    }
}
