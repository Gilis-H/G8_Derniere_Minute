<?php
declare(strict_types=1);
require __DIR__ . '/../config/preparation.php';
$titre = 'Préparation';
$lienAccueil = 'preparation.php';
try {
    [$bd, $login] = connexionAtelier($demo, false);
    $modele = new PreparationModele($bd, $login);
    $controleur = new PreparationController(new PreparationService($modele));
    $fiche = $controleur->traiter($_SERVER['REQUEST_METHOD'], $_GET, $_POST, $jeton);
    if (isset($fiche['redirection'])) {
        if ($demo) {
            PreparationDemo::conserver($bd);
        }
        $_SESSION['message_atelier'] = $fiche['message'];
        header('Location: preparation.php' . $fiche['redirection'], true, 303);
        exit;
    }
    $message = $_SESSION['message_atelier'] ?? null;
    unset($_SESSION['message_atelier']);
} catch (Throwable $e) {
    $erreur = erreurAtelier($e);
}
ob_start();
require __DIR__ . '/../views/VuePreparation.php';
$contenu = ob_get_clean();
require __DIR__ . '/../views/gabarit.php';
