<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Asignar el rol de un usuario: php artisan user:role correo@ejemplo.com moderador
Artisan::command('user:role {email} {role : superusuario | moderador | usuario}', function (string $email, string $role) {
    $roles = ['superusuario' => User::ROLE_SUPERUSER, 'moderador' => User::ROLE_MODERATOR, 'usuario' => User::ROLE_USER];

    if (! isset($roles[$role])) {
        $this->error('Rol inválido. Usa: ' . implode(', ', array_keys($roles)) . '.');

        return 1;
    }

    $user = User::where('email', strtolower($email))->first();
    if (! $user) {
        $this->error("No hay un usuario con el correo {$email}.");

        return 1;
    }

    if ($blocker = $user->roleChangeBlocker($roles[$role])) {
        $this->error($blocker);

        return 1;
    }

    $user->forceFill(['role_id' => $roles[$role]])->save();
    $this->info("{$user->username} ahora es {$user->roleLabel()}.");

    return 0;
})->purpose('Cambia el rol de un usuario (superusuario, moderador o usuario)');

// Versiones livianas de las fotos de topo subidas antes de que existieran: la de 1200 px (zona en el teléfono) y
// la miniatura de 400 px (portada en el sector). php artisan topos:small-images
// Usa saveQuietly: son derivados técnicos de la misma foto, no un cambio de la comunidad para el historial.
Artisan::command('topos:small-images', function () {
    $pending = App\Models\Topo::withTrashed()
        ->where(fn ($q) => $q->whereNull('image_thumb')->orWhere(fn ($q) => $q->whereNull('image_sm')
            ->where(fn ($q) => $q->where('width', '>', App\Support\ImageUploader::TOPO_SMALL_SIDE)
                ->orWhere('height', '>', App\Support\ImageUploader::TOPO_SMALL_SIDE))))
        ->get();
    $disk = Illuminate\Support\Facades\Storage::disk('s3');
    $done = 0;

    foreach ($pending as $topo) {
        $label = "Topo #{$topo->id}".($topo->trashed() ? ' (en la papelera)' : '');
        $path = App\Support\ImageUploader::TOPOS.$topo->image;

        // fileExists (no exists): exists() también lista la "carpeta" si el archivo no está, y con algunos
        // endpoints de R2 eso lanza un error en vez de responder que no existe. Una foto con problemas se salta.
        try {
            if (! $disk->fileExists($path)) {
                $this->warn("{$label}: no se encontró {$path} en R2, se salta.");

                continue;
            }

            $image = Intervention\Image\Laravel\Facades\Image::read($disk->get($path));
            $changes = [];

            if (! $topo->image_sm && ($small = App\Support\ImageUploader::storeTopoSmall($image, $topo->image, $topo->width, $topo->height))) {
                $changes['image_sm'] = $small;
            }

            if (! $topo->image_thumb) {
                $changes['image_thumb'] = App\Support\ImageUploader::storeTopoThumb($image, $topo->image);
            }
        } catch (Throwable $e) {
            $this->warn("{$label}: no se pudo procesar ({$e->getMessage()}), se salta.");

            continue;
        }

        $topo->forceFill($changes)->saveQuietly();
        $done++;
        $this->line("{$label}: ".implode(' y ', array_map(fn ($key) => $key === 'image_sm' ? 'versión liviana' : 'miniatura', array_keys($changes))).' creada(s).');
    }

    $this->info("Fotos procesadas: {$done} de {$pending->count()} pendientes.");

    return 0;
})->purpose('Crea la versión liviana (1200 px) y la miniatura (400 px) de las fotos de topo que no las tienen');
