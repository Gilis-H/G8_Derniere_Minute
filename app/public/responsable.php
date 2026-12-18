<?php
declare(strict_types=1);
require_once __DIR__ . '/../services/AccesVlan.php';
AccesVlan::exiger('responsable.php');
require __DIR__ . '/../config/preparation.php';
$titre = 'Responsable d’équipe';
$lienAccueil = 'responsable.php';
try {
    [$bd, $login] = connexionIntranet();
    $fiche = (new PreparationModele($bd, $login, true))->inventaire();
} catch (Throwable $e) {
    $erreur = erreurIntranet($e);
}
ob_start();
require __DIR__ . '/../views/VueResponsable.php';
$contenu = ob_get_clean();
require __DIR__ . '/../views/gabarit.php';
