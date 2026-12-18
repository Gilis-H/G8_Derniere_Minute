# Mes réservations

Le schéma existant suffit. Le nom de l’équipe est partagé par toutes les réservations du même client, y compris celles de l’historique. Le compte extranet doit pouvoir modifier Equipe.nom_equipe et les colonnes date_jeu, id_scenario, id_creneau, nb_participants et id_statut de Reservation.

Une demande en attente reste modifiable avant son début. Le client peut annuler une demande en attente ou validée jusqu’à 86 400 secondes avant le début inclus, selon l’heure de Bruxelles. Une modification de date déplace aussi cette échéance. L’historique inclut les séances commencées et les demandes refusées, terminées ou annulées.

Tester avec `php tests/compte.php` et `php tests/preparation.php`. Sur MariaDB, vérifier avec deux comptes que les réservations restent séparées, puis valider une demande à l’accueil pendant que le formulaire de modification est ouvert. L’enregistrement doit être refusé.

## Vue de l’espace client

La vue `../app/views/Compte.php` est incluse par le point d’entrée `reservation.php`, après le traitement de la requête. Elle affiche la navigation de l’espace client et, selon l’état de la session, le formulaire de connexion ou la liste des réservations.

Les principales données qu’elle reçoit sont préparées par `reservation.php` :

| Variable | Rôle |
| --- | --- |
| `$historique` | Indique si la page affiche les réservations du client connecté. |
| `$ouvrir` | Ouvre la boîte de connexion après une demande d’accès ou une erreur de connexion. |
| `$erreurCompte` | Message affiché après un échec de connexion. |
| `$lignes` | Réservations à afficher, avec leurs droits d’action calculés côté serveur. |
| `$archives` | Sélectionne l’onglet historique plutôt que les réservations à venir. |
| `$scenarios_autorises` | Scénarios proposés dans le formulaire de modification. |
| `$jeton_csrf` | Jeton de session ajouté aux formulaires POST. |
| `$confirmation`, `$erreurAction` | Résultat affiché après une modification ou une annulation. |

La vue présente les détails d’une réservation et n’affiche les formulaires de modification ou d’annulation que si les droits calculés pour cette réservation le permettent. Cette présentation ne remplace pas les contrôles côté serveur : les actions POST sont traitées et revérifiées par le contrôleur et le modèle. Les messages et valeurs provenant des réservations sont échappés avant leur insertion dans le HTML.
