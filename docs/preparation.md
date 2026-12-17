# Préparation des mallettes

## Démonstration locale

Depuis la racine du dépôt, avec PHP 8.2 et PDO SQLite, lancer dans PowerShell :

```powershell
C:\xampp\php\php.exe -d "session.save_path=$env:TEMP" -S 127.0.0.1:8080 -t app/public
```

Le serveur PHP intégré active les données fictives uniquement en local, sans PREPARATION_DSN. Utilise le même navigateur pour les deux pages. Le stock, les défauts et les affectations sont conservés dans la session. Une nouvelle session privée permet de repartir de zéro. Arrêt du serveur avec Ctrl+C.

1. Ouvre [Préparation](http://127.0.0.1:8080/preparation.php). Sélectionne la mallette nº 1 pour la première séance de 14 h. Elle disparaît des choix de la deuxième séance de 14 h mais reste disponible à 16 h. Sélectionne « Sans mallette » pour la libérer.
2. Choisis « Créer une mallette », puis Braquage et Écriture miroir. Le miroir est inclus. La boîte peut être ajoutée indépendamment. Le filtre rouge est exclu car non conforme. Le bouton crée le contenu complet sans brouillon.
3. Reviens aux séances et essaie les deux mallettes dans les deux sens. Pour permuter, libère la première, change la deuxième, puis complète la première. Clique sur « Confirmer les changements ». Ouvre [Responsable](http://127.0.0.1:8080/responsable.php) pour retrouver le contenu et les fiches d’aide. Un retrait confirmé remet la séance en attente.
4. Inspecte la mallette et signale un défaut sur le miroir. Recharge les deux pages. La référence reste affichée pour identifier le problème, mais la mallette est invalide et ne peut plus être sélectionnée. Crée une autre mallette compatible et confirme son affectation pour la remplacer.
5. Dans « Inventaire complet », vérifie les accessoires et énigmes, y compris les éléments affectés et défectueux. Une fois le matériel réellement contrôlé ou réparé, le déclarer conforme rétablit sa disponibilité ou la validité de sa mallette si tout le reste est conforme.

## Comprendre le MVC

- [Point d’entrée](../app/public/preparation.php) et [configuration](../app/config/preparation.php) préparent session, accès aux données et affichage.
- [Contrôleur](../app/controllers/PreparationController.php) sélectionne la page en GET et traite les trois actions POST. Le jeton de session protège les écritures. Après succès, une redirection évite le double envoi.
- [Validateur](../app/models/PreparationValidator.php) contrôle la forme des identifiants. [Service](../app/services/preparation_service.php) décide si une création ou une affectation est possible. Il refait les vérifications dans la transaction au moment de l’écriture.
- [Accessoire](../app/models/entities/Accessoire.php) sait si un article est libre, en quantité positive et conforme. [Mallette](../app/models/entities/Mallette.php) vérifie que le contenu comporte des énigmes équipées et que tous les accessoires sont opérationnels. Les classes décrivent les données et leurs règles. Elles ne font aucune requête SQL.
- [Modèle](../app/models/PreparationModele.php) charge les données, construit les objets et écrit en base. [Démo](../app/models/PreparationDemo.php) fournit une base SQLite temporaire utilisant les mêmes méthodes.
- [Vue Préparation](../app/views/VuePreparation.php) et [vue Responsable](../app/views/VueResponsable.php) affichent le résultat. La seconde est en lecture seule et affiche les séances de l’animateur connecté.

Lance `C:\xampp\php\php.exe tests/preparation.php` pour vérifier localement les règles sur les données de démonstration.

## Installation MariaDB

Utiliser une **base vide**. Le dossier [scripts/db](scripts/db/) reprend la révision insert_db b0de0e3. Exécuter dans l’ordre creer_base_escape_game.sql, insert_employes.sql et insert_items.sql. L’ancien script à la racine de docs/scripts correspond à une autre version. Ne pas mélanger les deux schémas.

Deux changements sont à reporter dans les diagrammes : Seance.id_mallette devient facultatif jusqu’à confirmation et Mallette.id_scenario indique le thème choisi lors de la création. Une base existante ne sera pas mise à jour par cette installation. Aucun changement n’est appliqué automatiquement au serveur.

Les imports seuls ne créent pas de séances. Il faut des scénarios, créneaux, équipes, réservations validées et séances avec responsable. Le matériel importé commence avec operationnel à 0. Un préparateur doit contrôler puis déclarer conformes les articles concernés dans l’inventaire. Aucun défaut ne doit être levé automatiquement à l’import.

Configurer Apache/Kerberos pour les deux pages, avec REMOTE_USER authentifié sous la forme identifiant@DERNIERE.MINUTE.LAN. Aucun paramètre de formulaire ne fixe l’identité. Le compte court doit correspondre à Employe.id_ad et à la spécialisation Preparateur ou Responsable. Configurer côté serveur PREPARATION_DSN (exemple : mysql:host=127.0.0.1;dbname=escape_game;charset=utf8mb4), PREPARATION_DB_USER et PREPARATION_DB_PASSWORD, hors dépôt. Prévoir lecture des données et permissions pour créer une mallette, affecter les lignes de matériel, modifier leur conformité et associer la séance.

## Hypothèses et limites

- Le stock est commun aux préparateurs. Le créateur est enregistré dans Mallette.id_preparateur. Un préparateur peut inspecter une mallette existante et agir sur le matériel commun.
- Un ajout ou un contrôle isole un seul exemplaire. Si la ligne avait une quantité supérieure à un, le reste conserve ses propriétés dans une nouvelle ligne. Pour compter les exemplaires, additionner les quantités. Les exemplaires portant le même nom pour la même énigme sont interchangeables. L’état 0 ne distingue pas un objet non contrôlé d’un défaut constaté.
- Une mallette valide doit contenir au moins une énigme et un exemplaire conforme de chaque accessoire requis par chaque énigme. Un accessoire indépendant ne remplace jamais le matériel obligatoire. Un défaut sur un accessoire ajouté invalide la mallette.
- Dans « Inspecter », cocher la confirmation et choisir « Supprimer la mallette ». Les accessoires et énigmes sont libérés dans la même transaction, sans changer leur conformité. Toute référence par une séance, même passée, bloque la suppression.
- Les énigmes ne possèdent pas de champ de conformité. Leur disponibilité dépend de tous leurs accessoires requis. Le préparateur choisit le contenu adapté au thème. Il n’existe pas de liste obligatoire d’énigmes par thème.
- Le planning affiche les séances du jour et des jours suivants dont la réservation est validée. Les créneaux sont supposés durer une heure, comme dans le formulaire actuel. La même mallette peut resservir à une autre heure.
- Le thème de création reste indicatif. Toute mallette conforme et libre peut être choisie. [Le script des sélecteurs](../app/public/js/planning.js) recalcule les disponibilités locales à chaque changement. « Recharger le planning » abandonne les choix provisoires et récupère les modifications des autres préparateurs. Le serveur vérifie les changements ensemble sous verrou avant toute écriture.
- Le responsable voit son affectation après rechargement. Un défaut invalide la mallette dans toutes les séances qui lui sont associées. Les contrôles portent sur l’état actuel. L’accès via le vrai domaine AD reste à tester sur l’intranet.
