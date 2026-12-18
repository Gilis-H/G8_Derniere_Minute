<?php
date_default_timezone_set('Europe/Brussels');
try {
    $dsn = getenv('PREPARATION_DSN');
    $user = getenv('PREPARATION_DB_USER');
    if (!$dsn || !$user) {
        throw new RuntimeException('Configuration du pool PHP-FPM absente.');
    }
    $bd = new PDO($dsn, $user, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $exception) {
    error_log('Connexion MariaDB ' . $exception->getCode());
    http_response_code(500);
    exit('Connexion à la base indisponible.');
}
