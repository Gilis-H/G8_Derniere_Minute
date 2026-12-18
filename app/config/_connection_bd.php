<?php

date_default_timezone_set('Europe/Brussels');

$hote = getenv('DB_HOST') ?: 'localhost';
$nomBD = getenv('DB_NAME') ?: 'escape_game';
$user = getenv('DB_USER');
$mdp = getenv('DB_PASSWORD');

if (!is_string($user) || $user === '' || $user === 'root' || !is_string($mdp) || $mdp === '') {
    error_log('Database credentials are missing or invalid.');
    http_response_code(500);
    exit('La connexion à la base de données est indisponible.');
}

try {
    $bd = new PDO(
        'mysql:host=' . $hote . ';dbname=' . $nomBD . ';charset=utf8mb4',
        $user,
        $mdp,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        )
    );
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    die('La connexion à la base de données est indisponible.');
}
