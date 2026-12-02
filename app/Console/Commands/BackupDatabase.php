<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Bucket privado y distinto del de las fotos: ese es público y la base tiene los correos de los usuarios.
 * Se corre a mano: DOM Cloud Lite prohíbe cron. Restaurar: pg_restore --clean --no-owner -d <base> archivo.dump
 */
class BackupDatabase extends Command
{
    protected $signature = 'db:backup
        {--keep=30 : Días de respaldos que se conservan}
        {--connection= : Conexión de config/database.php (por defecto, la de la app)}';

    protected $description = 'Respalda la base PostgreSQL en el bucket privado de R2 y borra los respaldos viejos';

    public const FOLDER = 'db/';

    public function handle(): int
    {
        $connection = config('database.connections.'.($this->option('connection') ?: config('database.default')));

        if (($connection['driver'] ?? null) !== 'pgsql') {
            $this->error('db:backup solo funciona con PostgreSQL.');

            return self::FAILURE;
        }

        // No es un error: DOM Cloud ya respalda la base por su cuenta
        if (! config('filesystems.disks.backups.bucket')) {
            $this->warn('Falta BACKUP_AWS_BUCKET: respaldo omitido.');

            return self::SUCCESS;
        }

        $name = $connection['database'].'-'.now('UTC')->format('Y-m-d_Hi').'.dump';
        $tmp = tempnam(sys_get_temp_dir(), 'apacheta-backup-');

        try {
            // Por variable de entorno: en los argumentos se vería en la lista de procesos
            $result = Process::timeout(600)
                ->env(['PGPASSWORD' => (string) $connection['password']])
                ->run([
                    'pg_dump', '--format=custom', '--compress=9', '--no-owner', '--no-privileges',
                    '--host='.$connection['host'], '--port='.$connection['port'],
                    '--username='.$connection['username'], '--file='.$tmp, $connection['database'],
                ]);

            if ($result->failed() || ! filesize($tmp)) {
                $this->error('pg_dump falló: '.trim($result->errorOutput()));

                return self::FAILURE;
            }

            $size = filesize($tmp);
            $stream = fopen($tmp, 'rb');
            try {
                Storage::disk('backups')->writeStream(self::FOLDER.$name, $stream);
            } finally {
                is_resource($stream) && fclose($stream);
            }
        } catch (Throwable $e) {
            $this->error("No se pudo subir el respaldo: {$e->getMessage()}");

            return self::FAILURE;
        } finally {
            @unlink($tmp);
        }

        $this->info("Respaldo subido: {$name} (".number_format($size / 1048576, 1).' MB)');

        return $this->prune((int) $this->option('keep'));
    }

    private function prune(int $days): int
    {
        $disk = Storage::disk('backups');
        $limit = now()->subDays(max($days, 1))->getTimestamp();
        $deleted = 0;

        foreach ($disk->files(self::FOLDER) as $file) {
            if (str_ends_with($file, '.dump') && $disk->lastModified($file) < $limit) {
                $disk->delete($file);
                $deleted++;
            }
        }

        if ($deleted) {
            $this->line("Respaldos de más de {$days} días borrados: {$deleted}.");
        }

        return self::SUCCESS;
    }
}
