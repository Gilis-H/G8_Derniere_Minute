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
$demo = PHP_SAPI === 'cli-server'
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && getenv('PREPARATION_DSN') === false;

function connexionAtelier(bool $demo, bool $responsable): array
{
    if ($demo) {
        require_once __DIR__ . '/../models/PreparationDemo.php';
        return [PreparationDemo::ouvrir(), $responsable ? 'animation' : 'demo'];
    }
    if (PHP_SAPI === 'apache2handler' && getenv('DM_LOCAL_XAMPP') === '1'
        && ($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1'
        && ($_SERVER['AUTH_TYPE'] ?? '') === 'Basic') {
        $compte = $responsable ? 'responsable' : 'atelier';
        if (($_SERVER['REMOTE_USER'] ?? '') !== $compte) {
            throw new DomainException("Cette page nécessite le compte local $compte.", 403);
        }
        require __DIR__ . '/_connection_bd.php';
        $bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $bd->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        $bd->exec('SET NAMES utf8mb4');
        $role = $responsable ? 'Responsable' : 'Preparateur';
        $login = $bd->query("SELECT id_ad FROM Employe JOIN $role USING (id_employe)
            ORDER BY id_employe LIMIT 1")->fetchColumn();
        if (!$login) {
            throw new DomainException("Aucun employé disponible pour le compte $compte.", 403);
        }
        return [$bd, $login];
    }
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

function erreurAtelier(Throwable $e): string
{
    if ($e instanceof DomainException) {
        http_response_code($e->getCode() === 403 ? 403 : 422);
        return $e->getMessage();
    }
    http_response_code(500);
    error_log('Atelier : ' . get_class($e) . ' / ' . $e->getCode());
    return 'Inventaire indisponible. Vérifie la configuration et le schéma MariaDB.';
}
