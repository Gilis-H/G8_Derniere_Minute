# Rapport MVC — référence historique, 17 décembre 2026

> Ce document reprend l’analyse et le bilan présents dans `docs/documentation.md`. Il décrit la branche `web/optimisation_adaptation` au commit `6df7590`, pas l’état actuel du package `04-production`. À conserver comme référence de travail; à mettre à jour avant de le remettre comme rapport final.

<a id="sommaire"></a><a id="doc-rapport-mvc"></a>

## Dernière Minute — Analyse du MVC et des quatre parcours

17 décembre 2026 · Branche `web/optimisation_adaptation` · Révision `6df7590`  
[Consulter le bilan des réalisations et des tests](#doc-bilan-mvc)

### 1. Ce que peut faire un utilisateur aujourd’hui

Un client peut ouvrir le formulaire, choisir une date et un scénario et recevoir des erreurs de saisie. Avec une demande valide, il obtient un message indiquant que le modèle doit être connecté. **Aucune réservation ne peut être enregistrée depuis la page livrée.** Les trois interfaces du personnel ne sont pas présentes dans le code PHP de cette branche. L’accueil dispose déjà d’un diagramme de séquence.

La priorité est de relier le formulaire à MariaDB et de faire apparaître une première demande en attente sur l’écran d’accueil. Cela donnera à l’équipe un parcours vérifiable avant de brancher les deux autres écrans. Les quatre pages peuvent partager les mêmes services sans exposer aux clients les fonctions internes.

### 2. Comment le MVC doit fonctionner

Dans cette architecture, une page correspond à un parcours utilisateur. Elle peut traiter plusieurs requêtes et afficher plusieurs états. Les quatre étapes internes du formulaire ne constituent donc pas les quatre pages métier.

| Couche | Responsabilité | Exemple dans le projet |
|---|---|---|
| Point d’entrée public | Recevoir la requête, construire les dépendances, lancer le contrôleur et rendre la vue | `public/reservation.php` |
| Contrôleur | Identifier l’action, vérifier l’accès, appeler le validateur et le service, choisir la réponse | Demander les disponibilités ou envoyer une réservation |
| Validateur | Contrôler les entrées, types et formats avec des erreurs par champ | Date réelle, scénario autorisé, effectif positif |
| Service métier | Décider si l’action est permise et coordonner les opérations | Contrôler la disponibilité et créer la demande |
| Modèle | Représenter les objets métier et leurs règles | Une réservation avec ses références et son statut |
| Accès aux données | Lire et écrire avec PDO, gérer les transactions et convertir les résultats SQL | Chercher les créneaux occupés et enregistrer une demande |
| Vue et gabarit | Présenter les données, les erreurs et les actions accessibles | Formulaire, liste de demandes, fiche de mallette |

Le dossier d’accès aux données peut être ajouté à `app/models/` ou isolé dans `app/repositories/`. Le service doit recevoir explicitement cet objet. Une vue ne devrait ni interroger MariaDB ni décider qu’un utilisateur est autorisé.

### 3. Chemin d’exécution constaté

```mermaid
flowchart TD
    A["Navigateur"] --> B["public/reservation.php"]
    B --> C["ReservationController::traiter"]
    C --> D["ReservationValidator"]
    D -->|Saisie invalide| E["État avec erreurs"]
    D -->|Choix valide| F["ReservationService::modeleDisponible"]
    F -->|Actuellement faux| G["Message de blocage"]
    F -. "Dépendance à fournir" .-> H["Accès aux données PDO"]
    H -.-> I["MariaDB"]
    E --> J["VueFormulaire puis gabarit"]
    G --> J
    J --> A
```

1. [Le point d’entrée](../04-production/app/public/reservation.php) instancie le contrôleur sans argument. Il transmet la méthode HTTP, les paramètres GET et les données POST, puis extrait les champs du tableau d’état. La vue est capturée dans un tampon et intégrée au gabarit.
2. [Le contrôleur](../04-production/app/controllers/ReservationController.php#L14) crée par défaut un service sans modèle. Un GET initial prépare l’étape `date`. Un GET avec `etape=creneaux` valide date et scénario. Les erreurs ramènent au premier écran.
3. [Le validateur](../04-production/app/models/ReservationValidator.php) contrôle sept scénarios codés en dur, l’existence de la date, les noms, l’adresse électronique et la présence du créneau. Le test d’une date passée a réussi alors qu’une réservation dans le passé devrait être refusée.
4. [Le service](../04-production/app/services/reservation_service.php#L21) attend un objet offrant `trouverCreneauxOccupes(date, scenario)` et `enregistrerSiDisponible(reservation)`. Cet objet vaut actuellement `null`. [L’entité Reservation](https://github.com/Gilis-H/G8_Derniere_Minute/blob/6df7590be78261a3f5154b69b8e251d88a422667/app/models/reservation.php) contient six valeurs, des accesseurs et une conversion en tableau. Lui passer directement cette entité ne fournirait aucune des deux méthodes.
5. Le [contrôle de disponibilité](../04-production/app/controllers/ReservationController.php#L77) bloque la recherche. Un POST direct valide est aussi bloqué avant écriture. Si un modèle est fourni, le service soustrait les créneaux occupés aux sept départs horaires de 14 h à 20 h. Le contrôleur revérifie le choix avant de demander l’enregistrement et prévoit de traiter un refus concurrent.
6. [La vue](../04-production/app/views/VueFormulaire.php) échappe les champs affichés et prévoit choix, indisponibilité, formulaire détaillé et succès. Son message de succès annonce une réservation confirmée, alors que le métier impose une décision de l’accueil. Préférer « Demande reçue, en attente de validation ». Le [gabarit](../04-production/app/views/gabarit.php) référence `style.css` et `index.php`, absents de la racine publique.
7. Le [fichier de connexion](../04-production/app/config/_connection_bd.php) existe mais le parcours ne le charge pas. Il configure le fuseau horaire et une connexion locale. Centraliser l’initialisation, utiliser `utf8mb4`, fournir les paramètres hors dépôt et journaliser les erreurs techniques côté serveur sans afficher le détail PDO au visiteur.

### 4. Fonctionnement cible par page

Les noms de routes ci-dessous sont des propositions. Seule `reservation.php` est actuellement présente. Les schémas de séquence [Réservation](../02-web/diagramme_sequence_reservation.puml) et [Accueil](../02-web/diagramme_sequence_accueil.puml) décrivent des comportements prévus. Les URL courtes de ces dessins ne disposent pas de routage vérifié.

#### Accueil — personnel d’accueil, intranet

- **Lire** les demandes en attente avec date de jeu, créneau, scénario, référent, équipe et effectif. Afficher une liste vide explicite quand aucune demande ne reste.
- **Décider** depuis la fiche. Le serveur identifie l’agent connecté, vérifie son rôle et accepte uniquement une transition de `en_attente` vers `validee` ou `refusee` pour ce parcours.
- **Enregistrer** le statut et `id_agent_accueil` ensemble. Conditionner la mise à jour au statut initial. Si deux agents répondent, le second reçoit l’état courant sans écraser la première décision.
- **Transmettre** les demandes validées à la préparation. Une demande refusée ne doit pas produire de séance. Le diagramme d’accueil prévoit un changement de statut, mais aucun contrôleur, service de décision, accès SQL ou écran correspondant n’existe ici.

#### Réservation — client référent, extranet

- Identifier le client connecté, préremplir ses coordonnées, sélectionner ou créer son équipe, saisir le nombre de participants, le scénario, la date et le créneau. Le formulaire actuel demande uniquement les coordonnées et le choix de jeu.
- Charger les scénarios et les créneaux disponibles depuis la base. Valider à nouveau les identifiants côté serveur. Associer l’équipe au client de la session et appliquer la règle d’une réservation active à la fois.
- Créer la demande en transaction, retourner sa référence et afficher son statut. Après succès, rediriger vers un récapitulatif pour éviter une resoumission au rafraîchissement.
- Définir la capacité par date, créneau et scénario. Si une seule équipe est admise, deux requêtes simultanées doivent aboutir à une seule occupation active. Si plusieurs mallettes permettent des séances parallèles, réserver une ressource disponible. Les annulations et refus doivent libérer la capacité suivant la règle retenue. Un simple contrôle préalable en PHP ne suffit pas.

#### Préparation — agent de préparation, intranet

- Partir des réservations validées, afficher le scénario et la mallette associée ou à affecter. Identifier le préparateur depuis sa session. Le terme « technicien » doit être rapproché de la fonction « Agent de préparation » déjà utilisée pour l’import.
- Afficher les accessoires de la mallette, les quantités, les énigmes liées et les accessoires indépendants. Inclure la boîte cadenassable même si elle ne référence aucune énigme. Vérifier aussi que le matériel requis appartient à la bonne mallette.
- Enregistrer pour chaque ligne « conforme » ou « non conforme » et un commentaire éventuel. Recharger la page pour prouver la persistance. Contrôler que chaque ligne soumise appartient à la mallette autorisée.
- `Accessoire.operationnel` représente l’état courant. Sa valeur initiale à faux confond un objet non contrôlé et un objet en défaut. Une fiche de contrôle datée par séance, préparateur et accessoire permettrait de distinguer ces cas et de garder l’historique. Une ligne de quantité deux ne distingue pas deux exemplaires dont un seul fonctionne.
- Proposition à valider avec le groupe : empêcher la remise tant qu’un élément indispensable est absent, non contrôlé ou non conforme. Prévoir un nouveau contrôle après remplacement.

#### Responsable d’équipe — animateur chargé de la séance, intranet

- Limiter la liste aux séances attribuées au responsable connecté. Afficher le scénario, la date, l’équipe, les énigmes, les fiches d’aide et l’inventaire avec le résultat de la préparation.
- Utiliser `Enigme.consigne` et `Enigme.solution` comme première source de copions si leur contenu suffit. Pour des fiches rédigées séparément, prévoir un contenu lié au scénario ou à l’énigme. Ne pas exposer les solutions sur l’extranet.
- **Hypothèse à confirmer** — le bouton atteste que le responsable a pris connaissance du dossier et reçu la mallette. Il pourrait s’intituler « Confirmer la prise en charge ». Conserver l’auteur, la séance et la date. Un second clic doit retrouver la même confirmation. Une prise en charge ne signifie pas que la séance est terminée.
- Aucun écran ni enregistrement de cette confirmation n’apparaît dans les sources examinées. Si le bouton doit plutôt lancer ou clôturer la séance, adapter son libellé et sa transition avant de développer.

### 5. Données et intégration entre les branches

Les références Git utilisées sont locales au moment de l’examen. Aucune fusion n’a été effectuée.

| Référence | Ce qu’elle apporte | Conséquence |
|---|---|---|
| `web/optimisation_adaptation` · `6df7590` | PHP, deux diagrammes UML et [ancien schéma](https://github.com/Gilis-H/G8_Derniere_Minute/blob/6df7590be78261a3f5154b69b8e251d88a422667/docs/scripts/creer_base_escape_game.sql) avec `Reservations`, `Sceance`, `Animateur`, `Affectation` | Les noms et les relations divergent du schéma récent. |
| `origin/main` · `7841d67` | Schéma MariaDB sous `docs/scripts/db/`, imports et tables de rôles. Dans `app/`, seuls des fichiers de maintien des dossiers sont suivis. | Intégrer le code PHP et le SQL dans une même version testable. |
| `insert_db` · `b0de0e3` | Ajout de `Accessoire.id_enigme` facultatif et des affectations dans l’import | Référence proposée pour les quatre pages. Ce lien manque dans la révision de `origin/main` examinée. |
| `origin/serveur_linux` · `1b017e9` | Configuration SSO, notamment `docs/scripts/linux/05_sso.sh` | Présence de scripts uniquement. Déploiement et connexion effective non vérifiés. |

#### Relations à utiliser dans le modèle récent

- **Accueil et réservation** — joindre `Reservation` à `Client`, `Equipe`, `Creneau`, `Scenario` et `Statut`. Le lien vers l’agent est facultatif avant décision. La clé composée équipe/client garantit la cohérence du référent. L’unicité actuelle de `Equipe.id_client` limite aussi le renouvellement des équipes dans le temps.
- **Planification** — une réservation donne lieu au plus à une séance. `Seance` impose responsable et mallette dès la création, et `Mallette` impose un préparateur. Il faut donc affecter les ressources avant la création de la séance ou distinguer une étape de planification. Proposition pour la première version : afficher les demandes validées sans séance au préparateur et finaliser la séance quand les affectations sont connues.
- **Contenu** — le scénario est obtenu par la réservation. Les énigmes et accessoires sont rattachés à la mallette. Il manque une règle de composition attendue par scénario pour détecter automatiquement un élément oublié. Une association facultative vers une énigme ne garantit pas que chaque énigme possède un accessoire.
- **Import** — prévoir des données de démonstration pour les clients, scénarios, créneaux, mallettes et affectations. Les imports employés et matériel ne constituent pas une séance prête à jouer. La procédure `reserver_creneau` attend des identifiants et un effectif. Elle crée une demande en attente. L’adaptation PHP doit gérer explicitement la concurrence et les erreurs métier.

### 6. Accès, fiabilité et décisions à prendre

L’extranet utilise le compte client. L’intranet s’appuie sur l’identité authentifiée fournie par Apache. La configuration Linux consultée conserve le domaine dans `REMOTE_USER` alors que `Employe.id_ad` contient le nom court. Vérifier le domaine attendu avant la correspondance. Le domaine AD confirmé est `derniere.minute.lan`. La correction locale de `serveur_linux` reste à vérifier sur le serveur déployé. Réserver les opérations métier aux employés reconnus et au rôle prévu, y compris lors d’un accès direct à une action.

Pour chaque écriture, prévoir une vérification de session, des droits sur la ressource, un jeton CSRF, des requêtes préparées et une gestion transactionnelle. Le serveur doit déterminer l’identité de l’auteur. Distinguer une liste vide, un conflit de réservation et une panne de base. Conserver les messages compréhensibles et les saisies valides.

**Décisions qui conditionnent le développement** — préciser la capacité simultanée, qui affecte le responsable et la mallette, comment traiter les exemplaires multiples et ce qu’atteste le bouton final. Aucune de ces décisions ne doit être déduite des seules données d’exemple.

### 7. Ordre de réalisation recommandé

1. Réunir le PHP et le schéma récent dans un environnement de test. Ajouter un scénario, un créneau, une équipe, une mallette et les comptes de démonstration nécessaires. Corriger la navigation et les formats d’heure.
2. Connecter le service à MariaDB, sécuriser la session client et créer une demande en attente visible par l’accueil. Tester deux demandes simultanées et une date passée.
3. Vérifier le SSO et les rôles côté serveur. Livrer la validation et le refus par l’accueil, puis l’affectation des ressources.
4. Enregistrer les contrôles du matériel. Tester le cas d’une non-conformité puis d’une correction.
5. Afficher les copions et la mallette au responsable affecté. Enregistrer une confirmation unique et vérifier sa persistance.

La [grille de recette](#recette) précise ce qu’il faut observer pour accepter ces livraisons.

[Retour au sommaire](#sommaire)

---

<a id="doc-bilan-mvc"></a>

## Dernière Minute — Bilan des réalisations MVC

17 décembre 2026 · État local de `web/optimisation_adaptation` au commit `6df7590`  
[Analyse détaillée des parcours et de l’architecture](#doc-rapport-mvc)

**À retenir pour la réunion** — Une des quatre pages possède un point d’entrée PHP. Le client peut choisir une date et un scénario, mais ne peut pas finaliser sa réservation. Les trois pages internes restent à développer. Le groupe dispose déjà de diagrammes, de composants PHP et de scripts de base de données réutilisables. Aucun parcours complet de la demande à la confirmation du responsable n’a été démontré.

### Ce qui existe pour chaque page

| Page | Déjà réalisé | Ce que l’on peut montrer aujourd’hui | Prochaine preuve attendue |
|---|---|---|---|
| Accueil | [Diagramme de séquence](../02-web/diagramme_sequence_accueil.puml) avec liste, changement de statut, erreurs et conflits | Déroulement prévu sur le diagramme. Aucun écran PHP. | Un agent valide ou refuse une demande. La décision et son auteur restent visibles après rechargement. |
| Réservation | [Diagramme](../02-web/diagramme_sequence_reservation.puml), contrôleur, validateur, service, entité, vues et point d’entrée | Formulaire initial et erreurs de date ou de scénario. Le cas valide affiche un message de blocage. | Un client réserve pour son équipe et retrouve une demande en attente en base. |
| Préparation | Inventaire CSV et, dans `insert_db`, liens matériel–énigme et indicateur opérationnel | Données et schéma consultables. Aucun écran de contrôle. | Un préparateur enregistre une conformité et un défaut puis retrouve les deux décisions. |
| Responsable d’équipe | Le modèle de données récent relie responsable, séance, réservation et mallette. Consignes et solutions disponibles. | Relations et données sources uniquement. | Le responsable voit son dossier et ses aides puis retrouve sa confirmation datée. |

### Inventaire du code réutilisable

| Élément | Travail déjà effectué | Limite actuelle |
|---|---|---|
| [Entrée PHP](../04-production/app/public/reservation.php) | Transmet GET et POST, prépare la vue et le gabarit | Aucun objet d’accès aux données injecté |
| [Contrôleur](../04-production/app/controllers/ReservationController.php) | Gère étapes, erreurs, nouvelle vérification et refus de l’enregistrement | Les étapes avancées nécessitent une dépendance absente |
| [Validateur](../04-production/app/models/ReservationValidator.php) | Contrôle de six champs et liste de sept scénarios | Date passée acceptée, équipe et effectif absents |
| [Entité](https://github.com/Gilis-H/G8_Derniere_Minute/blob/6df7590be78261a3f5154b69b8e251d88a422667/app/models/reservation.php) | Regroupe les six valeurs et fournit les accesseurs | Pas de statut, d’identifiants métier ni de persistance |
| [Service](../04-production/app/services/reservation_service.php) | Filtre les heures proposées, construit la réservation, délègue sa sauvegarde | Sept horaires fixes et comparaison textuelle des heures |
| [Formulaire](../04-production/app/views/VueFormulaire.php) et [gabarit](../04-production/app/views/gabarit.php) | Rendu conditionnel et échappement HTML | Message de succès prématuré, lien d’accueil et feuille de style sans cible |
| [Configuration](../04-production/app/config/_connection_bd.php) | Fichier de connexion PDO présent | Non utilisé dans le parcours testé |

#### Travaux disponibles sur d’autres branches

- `origin/main@7841d67` regroupe le schéma MariaDB modernisé et les imports. L’application PHP de la branche web reste à intégrer.
- `insert_db@b0de0e3` ajoute le lien entre accessoires et énigmes. Les essais MariaDB précédents ont validé 18 tables, 35 employés, 11 énigmes, 15 accessoires et 14 liens. La boîte cadenassable reste indépendante. Ces chiffres proviennent des tests SQL antérieurs, pas d’une lecture de la base déployée.
- `origin/serveur_linux@1b017e9` contient les scripts et le guide Kerberos. L’accès réel depuis un poste du domaine, la correspondance avec les employés et les autorisations PHP restent à démontrer.

### Contrôles effectués pour ce bilan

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

#### Démonstration reproductible

Depuis la racine du dépôt, sur le poste XAMPP, démarrer un serveur local de développement.

```powershell
C:/xampp/php/php.exe -S 127.0.0.1:8080 -t app/public
```

Ouvrir [le formulaire local](http://127.0.0.1:8080/reservation.php). Choisir une date future et « espion », puis demander les disponibilités. Le message de modèle non connecté est le résultat attendu sur cette révision. Arrêter le serveur avec Ctrl+C. Ce protocole permet une démonstration manuelle ultérieure. Les essais ci-dessus ont été réalisés en ligne de commande.

<a id="recette"></a>

### Grille de recette à compléter par le groupe

Ces cases décrivent les validations à réaliser après intégration. Elles ne représentent pas des tests déjà réussis.

- [ ] **Client** — Une réservation valide crée une demande en attente avec le bon référent, l’équipe, l’effectif, le scénario et le créneau.
- [ ] **Capacité** — Deux personnes demandent la dernière place simultanément. Une seule demande est retenue et l’autre reçoit une explication.
- [ ] **Accueil** — Deux agents ouvrent la même demande. La deuxième décision ne remplace pas la première. Un refus ne déclenche aucune préparation.
- [ ] **Préparation** — La demande validée permet de retrouver la mallette. Le matériel indépendant est visible. Un défaut enregistré reste visible après reconnexion.
- [ ] **Responsable** — Seules les séances autorisées sont accessibles. Les aides et l’inventaire correspondent au scénario. Deux clics ne créent pas deux confirmations.
- [ ] **Accès** — Un client ne voit ni copions ni pages internes. Un salarié sans rôle métier ne peut effectuer aucune opération réservée. Chaque rôle est testé avec un compte distinct.
- [ ] **Parcours collectif** — Démontrer les quatre pages sur une même réservation et vérifier les écritures depuis une nouvelle session.

**Premier objectif commun** — une demande créée par un client apparaît chez l’agent d’accueil après rechargement, avec le même identifiant et le statut `en_attente`.

[Retour au sommaire](#sommaire)

---

