<?php

require_once __DIR__ . '/../controllers/AccueilController.php';

$methode = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$etat = (new AccueilController())->traiter($methode, $_GET, $_POST);

$titre = 'Accueil - réservations';
$reservations = $etat['reservations'];
$statuts_autorises = $etat['statuts_autorises'];
$erreurs = $etat['erreurs'];
$reservation_modifiee = $etat['reservation_modifiee'];
$message = $etat['message'];
$afficher_liste = $etat['afficher_liste'];
$afficher_resultat = $etat['afficher_resultat'];

ob_start();
require __DIR__ . '/../views/VueAccueil.php';
$contenu = ob_get_clean();

require __DIR__ . '/../views/gabarit.php';
