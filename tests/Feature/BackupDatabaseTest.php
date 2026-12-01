<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

// php artisan db:backup: pg_dump (simulado) → bucket privado "backups". La suite corre en SQLite, así que se finge
// una conexión pgsql: el comando solo lee su configuración, no se conecta.

beforeEach(function () {
    Config::set('database.connections.backup_pg', [
        'driver' => 'pgsql', 'host' => 'localhost', 'port' => 5432,
        'database' => 'apacheta', 'username' => 'apacheta', 'password' => 'clave$secreta',
    ]);
    Config::set('filesystems.disks.backups.bucket', 'apacheta-respaldos');
    Storage::fake('backups');
});

// pg_dump falso: escribe un archivo donde le dicen (--file=) y responde según $exitCode
function fakePgDump(int $exitCode = 0): void
{
    Process::fake(function (PendingProcess $process) use ($exitCode) {
        $file = collect($process->command)->first(fn ($arg) => str_starts_with($arg, '--file='));
        if ($exitCode === 0) {
            file_put_contents(substr($file, 7), 'PGDMP falso');
        }

        return Process::result(errorOutput: $exitCode ? 'connection refused' : '', exitCode: $exitCode);
    });
}

test('sube el respaldo al bucket privado sin pasar la contraseña en los argumentos', function () {
    fakePgDump();

    $this->artisan('db:backup', ['--connection' => 'backup_pg'])->assertSuccessful();

    $files = Storage::disk('backups')->files('db');
    expect($files)->toHaveCount(1)
        ->and($files[0])->toMatch('/^db\/apacheta-\d{4}-\d{2}-\d{2}_\d{4}\.dump$/')
        ->and(Storage::disk('backups')->get($files[0]))->toBe('PGDMP falso');

    Process::assertRan(fn (PendingProcess $process) => $process->command[0] === 'pg_dump'
        && $process->environment['PGPASSWORD'] === 'clave$secreta'
        && ! str_contains(implode(' ', $process->command), 'clave$secreta'));
});

test('borra solo los respaldos más viejos que --keep', function () {
    fakePgDump();
    $disk = Storage::disk('backups');
    $disk->put('db/apacheta-viejo.dump', 'x');
    touch($disk->path('db/apacheta-viejo.dump'), now()->subDays(31)->getTimestamp());
    $disk->put('db/apacheta-reciente.dump', 'x');
    touch($disk->path('db/apacheta-reciente.dump'), now()->subDays(29)->getTimestamp());

    $this->artisan('db:backup', ['--connection' => 'backup_pg', '--keep' => 30])->assertSuccessful();

    expect($disk->exists('db/apacheta-viejo.dump'))->toBeFalse()
        ->and($disk->exists('db/apacheta-reciente.dump'))->toBeTrue()
        ->and($disk->files('db'))->toHaveCount(2);
});

test('si pg_dump falla no sube nada y termina con error', function () {
    fakePgDump(exitCode: 1);

    $this->artisan('db:backup', ['--connection' => 'backup_pg'])->assertFailed();

    expect(Storage::disk('backups')->files('db'))->toBeEmpty();
});

test('sin bucket configurado se omite sin error', function () {
    Config::set('filesystems.disks.backups.bucket', null);
    Process::fake();

    $this->artisan('db:backup', ['--connection' => 'backup_pg'])->assertSuccessful()->expectsOutputToContain('respaldo omitido');

    Process::assertNothingRan();
});

test('con otra base que no sea Postgres no intenta respaldar', function () {
    Config::set('database.connections.backup_sqlite', ['driver' => 'sqlite', 'database' => ':memory:']);
    Process::fake();

    $this->artisan('db:backup', ['--connection' => 'backup_sqlite'])->assertFailed();

    Process::assertNothingRan();
});
