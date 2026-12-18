<?php

/* Point d'entrée : transmet la requête au contrôleur, puis son état à la vue et au gabarit. */
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
]);
header('Cache-Control: no-store');
if (!isset($_SESSION['jeton_csrf_reservation'])) {
    $_SESSION['jeton_csrf_reservation'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../config/_connection_bd.php';
require_once __DIR__ . '/../controllers/ReservationController.php';

$methode = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$reservationModele = new ReservationModele($bd);
require_once __DIR__ . '/../controllers/CompteController.php';
$compte = new CompteController($reservationModele);
$erreurCompte = $compte->traiter();
$ouvrir = !isset($_SESSION['client']) && (isset($_GET['mes']) || $erreurCompte !== null);
$historique = $methode === 'GET' && isset($_GET['mes'], $_SESSION['client']);
$lignes = $historique ? $reservationModele->historiqueClient($_SESSION['client']) : [];
$reservationService = new ReservationService($reservationModele);
$etat = (new ReservationController($reservationService))->traiter(
    isset($_POST['compte']) ? 'GET' : $methode,
    $_GET,
    $_POST,
    $_SESSION['jeton_csrf_reservation']
);

$archives = ($_GET['mes'] ?? '') === 'historique';
$maintenant = time();
$afficher = [];
foreach ($lignes as $ligne) {
    $droits = ReglesReservation::droits($ligne, $maintenant);
    if ($droits['avenir'] !== $archives) {
        $afficher[] = $ligne + $droits;
    }
}
$lignes = $archives ? $afficher : array_reverse($afficher);
$confirmation = $_SESSION['confirmation'] ?? null;
$erreurAction = $_SESSION['erreur_action'] ?? null;
unset($_SESSION['confirmation'], $_SESSION['erreur_action']);
$titre = 'Réservation';
$style = 'css/reservations.css';
$lienAccueil = 'reservation.php';
$prenom = $etat['prenom'];
$nom = $etat['nom'];
$email = $etat['email'];
$date = $etat['date'];
$creneau = $etat['creneau'];
$scenario = $etat['scenario'];
$scenarios_autorises = $etat['scenarios_autorises'];
$erreurs = $etat['erreurs'];
$form_correct = $etat['form_correct'];
$reservation = $etat['reservation'];
$etape = $etat['etape'];
$creneaux_disponibles = $etat['creneaux_disponibles'];
$disponibilites_configurees = $etat['disponibilites_configurees'];
$message_disponibilites = $etat['message_disponibilites'];
$nom_equipe = $etat['nom_equipe'];
$nb_participants = $etat['nb_participants'];
if ($form_correct && $reservationModele->clientConfirme() !== null) {
    $compte->connecter($reservationModele->clientConfirme());
}
$jeton_csrf = $_SESSION['jeton_csrf_reservation'];

ob_start();
require __DIR__ . '/../views/Compte.php';
if (!$historique) {
    require __DIR__ . '/../views/VueFormulaire.php';
}
$contenu = ob_get_clean();

require __DIR__ . '/../views/gabarit.php';