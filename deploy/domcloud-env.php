<?php

/**
 * Crea el .env de producción en DOM Cloud, solo la primera vez. Si .env ya existe, no lo toca: ahí ya están las
 * claves que completaste a mano (R2, correo, MapTiler).
 *
 * Lo llama deploy/domcloud.yml con las variables que DOM Cloud entrega al script:
 *   php deploy/domcloud-env.php "$DOMAIN" "$DATABASE" "$USERNAME" "$PGPASSWD"
 *
 * Es un script en vez de comandos sed para no romperse con contraseñas que tienen símbolos (+, /, &, $).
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
    // DOM Cloud (plan Lite) no permite procesos permanentes (worker de la cola): los correos se envían en la misma petición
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
