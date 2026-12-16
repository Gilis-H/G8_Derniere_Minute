<?php

/* Point d'entrée : transmet la requête au contrôleur, puis son état à la vue et au gabarit. */
require_once __DIR__ . '/../controllers/ReservationController.php';

$methode = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$etat = (new ReservationController())->traiter($methode, $_GET, $_POST);

$titre = 'reservation';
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

ob_start();
require __DIR__ . '/../views/VueFormulaire.php';
$contenu = ob_get_clean();

require __DIR__ . '/../views/gabarit.php';