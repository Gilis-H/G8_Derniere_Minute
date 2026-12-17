<?php
declare(strict_types=1);

require_once __DIR__ . '/../controllers/PreparationController.php';
date_default_timezone_set('Europe/Brussels');
if (!session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true])) {
    http_response_code(500);
    exit('Session indisponible. Vérifie le dossier de sessions PHP.');
}
$jeton = $_SESSION['jeton_preparation'] ??= bin2hex(random_bytes(32));
$style = 'css/preparation.css';
$erreur = null;

function connexionIntranet(): array
{
    if (!preg_match('/^([^@\s]+)@DERNIERE\.MINUTE\.LAN$/iD', $_SERVER['REMOTE_USER'] ?? '', $identite)) {
        throw new DomainException('Connexion à l’intranet requise.', 403);
    }
    if (!getenv('PREPARATION_DSN') || !getenv('PREPARATION_DB_USER')) {
        throw new RuntimeException('Configuration MariaDB absente.');
    }
    $bd = new PDO(getenv('PREPARATION_DSN'), getenv('PREPARATION_DB_USER'), getenv('PREPARATION_DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return [$bd, $identite[1]];
}

function texte(mixed $valeur): string
{
    return htmlspecialchars((string)$valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function erreurIntranet(Throwable $e): string
{
    if ($e instanceof DomainException) {
        http_response_code($e->getCode() === 403 ? 403 : 422);
        return $e->getMessage();
    }
    http_response_code(500);
    error_log('Intranet : ' . get_class($e) . ' / ' . $e->getCode());
    return 'Inventaire indisponible. Vérifie la configuration et le schéma MariaDB.';
}
