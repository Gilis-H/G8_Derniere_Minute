# Mes réservations

Le schéma existant suffit. Le nom de l’équipe est partagé par toutes les réservations du même client, y compris celles de l’historique. Le compte extranet doit pouvoir modifier Equipe.nom_equipe et les colonnes date_jeu, id_scenario, id_creneau, nb_participants et id_statut de Reservation.

Une demande en attente reste modifiable avant son début. Le client peut annuler une demande en attente ou validée jusqu’à 86 400 secondes avant le début inclus, selon l’heure de Bruxelles. Une modification de date déplace aussi cette échéance. L’historique inclut les séances commencées et les demandes refusées, terminées ou annulées.

Tester avec `php tests/compte.php` et `php tests/preparation.php`. Sur MariaDB, vérifier avec deux comptes que les réservations restent séparées, puis valider une demande à l’accueil pendant que le formulaire de modification est ouvert. L’enregistrement doit être refusé.
