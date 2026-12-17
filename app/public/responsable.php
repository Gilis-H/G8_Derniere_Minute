<?php
declare(strict_types=1);
require __DIR__ . '/../config/preparation.php';
$titre = 'Responsable d’équipe';
$lienAccueil = 'responsable.php';
try {
    [$bd, $login] = connexionAtelier($demo, true);
    $fiche = (new PreparationModele($bd, $login, true))->inventaire();
} catch (Throwable $e) {
    $erreur = erreurAtelier($e);
}
ob_start();
require __DIR__ . '/../views/VueResponsable.php';
$contenu = ob_get_clean();
require __DIR__ . '/../views/gabarit.php';
