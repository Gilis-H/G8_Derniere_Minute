# Dernière Minute — Bilan des réalisations MVC

17 décembre 2026 · État local de `web/optimisation_adaptation` au commit `6df7590`  
[Analyse détaillée des parcours et de l’architecture](rapport_mvc.md)

**À retenir pour la réunion** — Une des quatre pages possède un point d’entrée PHP. Le client peut choisir une date et un scénario, mais ne peut pas finaliser sa réservation. Les trois pages internes restent à développer. Le groupe dispose déjà de diagrammes, de composants PHP et de scripts de base de données réutilisables. Aucun parcours complet de la demande à la confirmation du responsable n’a été démontré.

## Ce qui existe pour chaque page

| Page | Déjà réalisé | Ce que l’on peut montrer aujourd’hui | Prochaine preuve attendue |
|---|---|---|---|
| Accueil | [Diagramme de séquence](uml/diagramme_sequence_accueil.puml) avec liste, changement de statut, erreurs et conflits | Déroulement prévu sur le diagramme. Aucun écran PHP. | Un agent valide ou refuse une demande. La décision et son auteur restent visibles après rechargement. |
| Réservation | [Diagramme](uml/diagramme_sequence_reservation.puml), contrôleur, validateur, service, entité, vues et point d’entrée | Formulaire initial et erreurs de date ou de scénario. Le cas valide affiche un message de blocage. | Un client réserve pour son équipe et retrouve une demande en attente en base. |
| Préparation | Inventaire CSV et, dans `insert_db`, liens matériel–énigme et indicateur opérationnel | Données et schéma consultables. Aucun écran de contrôle. | Un préparateur enregistre une conformité et un défaut puis retrouve les deux décisions. |
| Responsable d’équipe | Le modèle de données récent relie responsable, séance, réservation et mallette. Consignes et solutions disponibles. | Relations et données sources uniquement. | Le responsable voit son dossier et ses aides puis retrouve sa confirmation datée. |

## Inventaire du code réutilisable

| Élément | Travail déjà effectué | Limite actuelle |
|---|---|---|
| [Entrée PHP](../app/public/reservation.php) | Transmet GET et POST, prépare la vue et le gabarit | Aucun objet d’accès aux données injecté |
| [Contrôleur](../app/controllers/ReservationController.php) | Gère étapes, erreurs, nouvelle vérification et refus de l’enregistrement | Les étapes avancées nécessitent une dépendance absente |
| [Validateur](../app/models/ReservationValidator.php) | Contrôle de six champs et liste de sept scénarios | Date passée acceptée, équipe et effectif absents |
| [Entité](../app/models/reservation.php) | Regroupe les six valeurs et fournit les accesseurs | Pas de statut, d’identifiants métier ni de persistance |
| [Service](../app/services/reservation_service.php) | Filtre les heures proposées, construit la réservation, délègue sa sauvegarde | Sept horaires fixes et comparaison textuelle des heures |
| [Formulaire](../app/views/VueFormulaire.php) et [gabarit](../app/views/gabarit.php) | Rendu conditionnel et échappement HTML | Message de succès prématuré, lien d’accueil et feuille de style sans cible |
| [Configuration](../app/config/_connection_bd.php) | Fichier de connexion PDO présent | Non utilisé dans le parcours testé |

### Travaux disponibles sur d’autres branches

- `origin/main@7841d67` regroupe le schéma MariaDB modernisé et les imports. L’application PHP de la branche web reste à intégrer.
- `insert_db@b0de0e3` ajoute le lien entre accessoires et énigmes. Les essais MariaDB précédents ont validé 18 tables, 35 employés, 11 énigmes, 15 accessoires et 14 liens. La boîte cadenassable reste indépendante. Ces chiffres proviennent des tests SQL antérieurs, pas d’une lecture de la base déployée.
- `origin/serveur_linux@1b017e9` contient les scripts et le guide Kerberos. L’accès réel depuis un poste du domaine, la correspondance avec les employés et les autorisations PHP restent à démontrer.

## Contrôles effectués pour ce bilan

Exécution locale avec PHP 8.2.12 en ligne de commande. Les tests de rendu appellent directement le point d’entrée avec GET et POST simulés. Les tests du service remplacent le modèle manquant par un objet temporaire en mémoire. Aucun serveur web, compte réel ou enregistrement MariaDB n’a été utilisé.

| Essai | Observation | Conclusion |
|---|---|---|
| Analyse syntaxique des huit fichiers PHP | Huit fichiers acceptés par `php -l` | Syntaxe valide |
| GET initial | Étape `date` et HTML produit | Premier écran disponible |
| GET du 30 février 2027 ou scénario inconnu | Erreur du champ concerné, retour au choix initial | Contrôles opérationnels |
| GET du 2 janvier 2027, scénario espion | Étape `creneaux`, message de modèle indisponible | Aucune disponibilité réelle |
| POST valide, créneau de 14 h | Erreur de disponibilité | Aucune écriture |
| POST avec courriel invalide | Erreur détectée mais étape de blocage affichée | L’erreur spécifique est masquée sans modèle |
| Validation du 1er janvier 2000 | Date acceptée | Ajouter le contrôle des dates passées |
| Modèle simulé qui accepte puis refuse une sauvegarde | Confirmation puis erreur sur le créneau | Les deux branches du contrôleur sont exécutables en simulation |
| Modèle simulé déclarant `15:00:00` occupé | `15:00` reste proposé | Normaliser les horaires ou comparer leurs identifiants |

### Démonstration reproductible

Depuis la racine du dépôt, sur le poste XAMPP, démarrer un serveur local de développement.

```powershell
C:/xampp/php/php.exe -S 127.0.0.1:8080 -t app/public
```

Ouvrir [le formulaire local](http://127.0.0.1:8080/reservation.php). Choisir une date future et « espion », puis demander les disponibilités. Le message de modèle non connecté est le résultat attendu sur cette révision. Arrêter le serveur avec Ctrl+C. Ce protocole permet une démonstration manuelle ultérieure. Les essais ci-dessus ont été réalisés en ligne de commande.

<a id="recette"></a>

## Grille de recette à compléter par le groupe

Ces cases décrivent les validations à réaliser après intégration. Elles ne représentent pas des tests déjà réussis.

- [ ] **Client** — Une réservation valide crée une demande en attente avec le bon référent, l’équipe, l’effectif, le scénario et le créneau.
- [ ] **Capacité** — Deux personnes demandent la dernière place simultanément. Une seule demande est retenue et l’autre reçoit une explication.
- [ ] **Accueil** — Deux agents ouvrent la même demande. La deuxième décision ne remplace pas la première. Un refus ne déclenche aucune préparation.
- [ ] **Préparation** — La demande validée permet de retrouver la mallette. Le matériel indépendant est visible. Un défaut enregistré reste visible après reconnexion.
- [ ] **Responsable** — Seules les séances autorisées sont accessibles. Les aides et l’inventaire correspondent au scénario. Deux clics ne créent pas deux confirmations.
- [ ] **Accès** — Un client ne voit ni copions ni pages internes. Un salarié sans rôle métier ne peut effectuer aucune opération réservée. Chaque rôle est testé avec un compte distinct.
- [ ] **Parcours collectif** — Démontrer les quatre pages sur une même réservation et vérifier les écritures depuis une nouvelle session.

**Premier objectif commun** — une demande créée par un client apparaît chez l’agent d’accueil après rechargement, avec le même identifiant et le statut `en_attente`.
