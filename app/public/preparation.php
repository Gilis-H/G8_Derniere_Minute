<?php
declare(strict_types=1);
require_once __DIR__ . '/../services/AccesVlan.php';
AccesVlan::exiger('preparation.php');
require __DIR__ . '/../config/preparation.php';
$titre = 'Préparation';
$lienAccueil = 'preparation.php';
try {
    [$bd, $login] = connexionIntranet();
    $modele = new PreparationModele($bd, $login);
    $controleur = new PreparationController(new PreparationService($modele));
    $fiche = $controleur->traiter($_SERVER['REQUEST_METHOD'], $_GET, $_POST, $jeton);
    if (isset($fiche['redirection'])) {
        $_SESSION['message_preparation'] = $fiche['message'];
        header('Location: preparation.php' . $fiche['redirection'], true, 303);
        exit;
    }
    $message = $_SESSION['message_preparation'] ?? null;
    unset($_SESSION['message_preparation']);
} catch (Throwable $e) {
    $erreur = erreurIntranet($e);
}
ob_start();
require __DIR__ . '/../views/VuePreparation.php';
$contenu = ob_get_clean();
require __DIR__ . '/../views/gabarit.php';
