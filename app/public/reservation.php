<?php

/* Point d'entrée : transmet la requête au contrôleur, puis son état à la vue et au gabarit. */
session_start();
if (!isset($_SESSION['jeton_csrf_reservation'])) {
    $_SESSION['jeton_csrf_reservation'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../config/_connection_bd.php';
require_once __DIR__ . '/../controllers/ReservationController.php';

$methode = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$reservationModele = new ReservationModele($bd);
$reservationService = new ReservationService($reservationModele);
$etat = (new ReservationController($reservationService))->traiter(
    $methode,
    $_GET,
    $_POST,
    $_SESSION['jeton_csrf_reservation']
);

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
$jeton_csrf = $_SESSION['jeton_csrf_reservation'];

ob_start();
require __DIR__ . '/../views/VueFormulaire.php';
$contenu = ob_get_clean();

require __DIR__ . '/../views/gabarit.php';