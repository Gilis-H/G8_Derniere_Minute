<?php

require_once __DIR__ . '/../services/AccesVlan.php';
AccesVlan::exiger('accueil.php');

session_start();
if (!isset($_SESSION['jeton_csrf_accueil'])) {
    $_SESSION['jeton_csrf_accueil'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../config/_connection_bd.php';
require_once __DIR__ . '/../models/ReservationModele.php';
require_once __DIR__ . '/../services/reservation_service.php';
require_once __DIR__ . '/../controllers/AccueilController.php';

$methode = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$reservationModele = new ReservationModele($bd);
$reservationService = new ReservationService($reservationModele);
$etat = (new AccueilController($reservationService))->traiter(
    $methode,
    $_GET,
    $_POST,
    $_SESSION['jeton_csrf_accueil']
);

$titre = 'Accueil — Réservations';
$style = 'css/reservations.css';
$lienAccueil = 'accueil.php';
$reservations = $etat['reservations'];
$statuts_autorises = $etat['statuts_autorises'];
$erreurs = $etat['erreurs'];
$reservation_modifiee = $etat['reservation_modifiee'];
$message = $etat['message'];
$afficher_liste = $etat['afficher_liste'];
$afficher_resultat = $etat['afficher_resultat'];
$jeton_csrf = $_SESSION['jeton_csrf_accueil'];

ob_start();
require __DIR__ . '/../views/VueAccueil.php';
$contenu = ob_get_clean();

require __DIR__ . '/../views/gabarit.php';
