<?php

date_default_timezone_set('Europe/Brussels');

$hote = 'localhost';
$nomBD = 'escape_game';
$user = 'root';
$mdp = '';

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
