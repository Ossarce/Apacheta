<?php

/**
 * Crea el .env de producción solo si no existe: un .env existente ya tiene las claves completadas a mano.
 * Es un script y no sed para no romperse con contraseñas con símbolos (+, /, &, $).
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

[, $domain, $database, $username, $password] = array_pad($argv, 5, '');

if (file_exists('.env')) {
    echo ".env ya existe: no se modifica.\n";
    exit(0);
}

if ($domain === '' || $database === '' || $username === '' || $password === '') {
    fwrite(STDERR, "Faltan datos del sitio (dominio, base, usuario o contraseña de PostgreSQL).\n");
    exit(1);
}

$env = file_get_contents('deploy/env.production.example');

// Entre comillas simples el .env toma el valor literal (sin reemplazar ${VAR}); si la clave trae una comilla
// simple, comillas dobles con \, " y $ escapados
$quote = fn (string $value) => ! str_contains($value, "'")
    ? "'{$value}'"
    : '"' . str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value) . '"';

$values = [
    'APP_URL' => "https://{$domain}",
    'DB_HOST' => 'localhost',
    'DB_DATABASE' => $database,
    'DB_USERNAME' => $username,
    'DB_PASSWORD' => $quote($password),
    // DOM Cloud Lite no permite un worker de la cola
    'QUEUE_CONNECTION' => 'sync',
];

foreach ($values as $key => $value) {
    $env = preg_replace_callback("/^{$key}=.*$/m", fn () => "{$key}={$value}", $env, 1, $count);
    if ($count === 0) {
        $env .= "\n{$key}={$value}\n";
    }
}

file_put_contents('.env', $env);
chmod('.env', 0600);

echo ".env creado para {$domain}. Completa a mano R2, correo y MapTiler (docs/DEPLOY-DOMCLOUD.md, paso 3).\n";
