# Dernière Minute — Documentation du projet

Le bilan MVC et les guides Linux décrivent des étapes différentes du projet. Les scripts Linux se trouvent dans `docs/scripts/linux/`.

## Sommaire

1. [Premiers pas en MVC avec la page Préparation](#doc-debuter-mvc)
2. [Dernière Minute — Analyse du MVC et des quatre parcours](#doc-rapport-mvc)
3. [Dernière Minute — Bilan des réalisations MVC](#doc-bilan-mvc)
4. [Mes réservations](#doc-espace-client)
5. [Préparation des mallettes](#doc-preparation)
6. [Comprendre planning.js ligne par ligne](#doc-planning-js)
7. [Dernière Minute · Guide de défense du site web](#doc-guide-oral-mvc)
8. [Dernière Minute sur AlmaLinux 9](#doc-readme)
9. [Authentification unique de l'intranet avec Active Directory](#doc-sso)
10. [Sauvegarde quotidienne sur AlmaLinux](#doc-sauvegardes)

<a id="doc-debuter-mvc"></a>

## Premiers pas en MVC avec la page Préparation

### 1. Que se passe-t-il quand tu ouvres une page PHP ?

Imagine que tu ouvres `preparation.php?id_mallette=1`. Le navigateur demande au serveur la page de la mallette 1. PHP s’exécute sur le serveur, qui renvoie du HTML. Le navigateur affiche ce HTML. Il ne se connecte jamais directement à MariaDB.

**MVC** signifie Modèle, Vue, Contrôleur. Les trois rôles répondent à trois questions.

| Question | Rôle | Exemple |
|---|---|---|
| Que demande l’utilisateur ? | Contrôleur | Lire la demande de consultation de la mallette 1 |
| Quelles données utiliser et quelles règles respecter ? | Modèle | Retrouver les accessoires de cette mallette |
| Comment présenter le résultat ? | Vue | Afficher un tableau avec une ligne par accessoire |

Dans ce projet, on répartit aussi le travail entre un validateur, qui vérifie la forme des données, et un service, qui applique les règles métier. Par exemple, vérifier que 1 est un entier positif relève de la validation. Vérifier que la mallette 1 est affectée au préparateur connecté relève du service.

### 2. Suivre la page existante dans l’éditeur

Ouvre [reservation.php](../app/public/reservation.php). Lis d’abord cette ligne.

```php
$etat = (new ReservationController())->traiter($methode, $_GET, $_POST);
```

Tu peux mentalement la décomposer ainsi.

```php
$controleur = new ReservationController();
$etat = $controleur->traiter($methode, $_GET, $_POST);
```

- Une **classe** décrit les données et les actions d’un type d’objet. Ici, la classe s’appelle `ReservationController`.
- `new` crée un objet de cette classe. Son constructeur `__construct` prépare notamment le service et le validateur.
- `->` permet d’appeler une méthode de cet objet. Une méthode est une fonction définie dans une classe.
- `$methode` désigne ici la méthode HTTP. GET sert à consulter, POST à soumettre une opération dans notre application.
- `$_GET` contient les paramètres de l’URL. `$_POST` contient ici les champs du formulaire envoyé en POST.
- `$etat` reçoit le résultat renvoyé par `return`. Ici, c’est un tableau associatif, un ensemble de valeurs accessibles par des noms.

Suis ensuite ces trois étapes.

1. Dans [ReservationController.php](../app/controllers/ReservationController.php#L34), trouve `traiter` et le tableau `$etat`. Au premier affichage, `$etat['etape']` vaut `'date'`.
2. Dans [reservation.php](../app/public/reservation.php), retrouve `$etape = $etat['etape'];`. Le point d’entrée rend cette valeur disponible à la vue. `ob_start()` commence à capturer le HTML produit. `ob_get_clean()` récupère ce HTML dans `$contenu`.
3. Dans [VueFormulaire.php](../app/views/VueFormulaire.php#L7), repère la condition sur `$etape`. Elle sélectionne le formulaire de date. Le [gabarit](../app/views/gabarit.php) insère ensuite le résultat dans la partie principale de la page.

**À vérifier toi-même** — Quand tu cliques sur « Afficher les disponibilités », quel fichier reçoit la demande ? Regarde les attributs `action` et `method` de la balise `form`.

**Réponse** — Le navigateur rappelle `reservation.php` en GET avec les choix de l’utilisateur. PHP repart du début. Le champ caché `etape=creneaux` permet au contrôleur de savoir quoi faire. Sur cette branche, la recherche s’arrête faute de connexion entre le service et le modèle de données. Le premier écran fonctionne donc sans MariaDB.

### 3. Premier exercice pour la préparation

Objectif : comprendre comment la vue affiche une liste avant d’ajouter SQL, le SSO et l’enregistrement. Ce fragment autonome illustre le principe avec deux lignes fictives.

```php
<?php
$accessoires = [
    ['nom_accessoire' => 'Lampe UV', 'quantite' => 1],
    ['nom_accessoire' => 'Boîte cadenassable', 'quantite' => 2],
];
?>
<h1>Matériel à contrôler</h1>
<?php if (empty($accessoires)): ?>
    <p>Aucun accessoire affecté à cette mallette.</p>
<?php else: ?>
    <ul>
    <?php foreach ($accessoires as $accessoire): ?>
        <li><?= htmlspecialchars($accessoire['nom_accessoire'], ENT_QUOTES, 'UTF-8') ?>
            × <?= (int) $accessoire['quantite'] ?></li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>
```

Le tableau extérieur contient toute la liste. Chaque tableau intérieur représente un accessoire. `foreach` passe successivement chaque ligne à la variable `$accessoire`. `<?= ... ?>` affiche une valeur. `htmlspecialchars` fait apparaître le nom comme du texte dans le HTML. `(int)` convertit la quantité en entier.

**Résultat attendu** — Deux lignes, « Lampe UV × 1 » et « Boîte cadenassable × 2 ». Si tu remplaces la liste par `$accessoires = [];`, seul le message de liste vide doit apparaître sous le titre.

### 4. Comment transformer l’exercice en vraie page

1. **Lecture avec données fictives.** Dans le découpage final, la liste vient du contrôleur. La vue ne garde que le rendu. Le point d’entrée transmet la liste et charge le gabarit comme pour la réservation.
2. **Lecture en base.** Le modèle reçoit une connexion PDO et recherche les accessoires de la mallette demandée. Utiliser le schéma récent de `insert_db`. Une jointure externe gauche (`LEFT JOIN`) conserve les objets sans énigme. C’est le cas de la boîte. Le résultat doit fournir les mêmes clés que le tableau de l’exercice.
3. **Contrôle d’accès.** Pour les vraies données, identifier le préparateur côté serveur et contrôler son affectation à chaque requête. Changer le numéro dans l’URL ne doit jamais donner accès à une autre mallette.
4. **Écriture.** Le formulaire envoie en POST les choix par identifiant d’accessoire. Le serveur vérifie les droits, le jeton du formulaire, les identifiants et les choix, puis enregistre les contrôles ensemble. Après rechargement, les valeurs doivent être conservées. Décider comment distinguer un matériel non contrôlé d’un défaut avant de coder cette étape.

Pour aujourd’hui, savoir expliquer le passage de la liste à la vue et le cas de la liste vide est un bon premier objectif. Pour la suite, consulte le [bilan](#doc-bilan-mvc) et le [rapport complet](#doc-rapport-mvc).

[Retour au sommaire](#sommaire)

---

<a id="doc-rapport-mvc"></a>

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

1. [Le point d’entrée](../app/public/reservation.php) instancie le contrôleur sans argument. Il transmet la méthode HTTP, les paramètres GET et les données POST, puis extrait les champs du tableau d’état. La vue est capturée dans un tampon et intégrée au gabarit.
2. [Le contrôleur](../app/controllers/ReservationController.php#L14) crée par défaut un service sans modèle. Un GET initial prépare l’étape `date`. Un GET avec `etape=creneaux` valide date et scénario. Les erreurs ramènent au premier écran.
3. [Le validateur](../app/models/ReservationValidator.php) contrôle sept scénarios codés en dur, l’existence de la date, les noms, l’adresse électronique et la présence du créneau. Le test d’une date passée a réussi alors qu’une réservation dans le passé devrait être refusée.
4. [Le service](../app/services/reservation_service.php#L21) attend un objet offrant `trouverCreneauxOccupes(date, scenario)` et `enregistrerSiDisponible(reservation)`. Cet objet vaut actuellement `null`. [L’entité Reservation](https://github.com/Gilis-H/G8_Derniere_Minute/blob/6df7590be78261a3f5154b69b8e251d88a422667/app/models/reservation.php) contient six valeurs, des accesseurs et une conversion en tableau. Lui passer directement cette entité ne fournirait aucune des deux méthodes.
5. Le [contrôle de disponibilité](../app/controllers/ReservationController.php#L77) bloque la recherche. Un POST direct valide est aussi bloqué avant écriture. Si un modèle est fourni, le service soustrait les créneaux occupés aux sept départs horaires de 14 h à 20 h. Le contrôleur revérifie le choix avant de demander l’enregistrement et prévoit de traiter un refus concurrent.
6. [La vue](../app/views/VueFormulaire.php) échappe les champs affichés et prévoit choix, indisponibilité, formulaire détaillé et succès. Son message de succès annonce une réservation confirmée, alors que le métier impose une décision de l’accueil. Préférer « Demande reçue, en attente de validation ». Le [gabarit](../app/views/gabarit.php) référence `style.css` et `index.php`, absents de la racine publique.
7. Le [fichier de connexion](../app/config/_connection_bd.php) existe mais le parcours ne le charge pas. Il configure le fuseau horaire et une connexion locale. Centraliser l’initialisation, utiliser `utf8mb4`, fournir les paramètres hors dépôt et journaliser les erreurs techniques côté serveur sans afficher le détail PDO au visiteur.

### 4. Fonctionnement cible par page

Les noms de routes ci-dessous sont des propositions. Seule `reservation.php` est actuellement présente. Les schémas de séquence [Réservation](uml/diagramme_sequence_reservation.puml) et [Accueil](uml/diagramme_sequence_accueil.puml) décrivent des comportements prévus. Les URL courtes de ces dessins ne disposent pas de routage vérifié.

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
| Accueil | [Diagramme de séquence](uml/diagramme_sequence_accueil.puml) avec liste, changement de statut, erreurs et conflits | Déroulement prévu sur le diagramme. Aucun écran PHP. | Un agent valide ou refuse une demande. La décision et son auteur restent visibles après rechargement. |
| Réservation | [Diagramme](uml/diagramme_sequence_reservation.puml), contrôleur, validateur, service, entité, vues et point d’entrée | Formulaire initial et erreurs de date ou de scénario. Le cas valide affiche un message de blocage. | Un client réserve pour son équipe et retrouve une demande en attente en base. |
| Préparation | Inventaire CSV et, dans `insert_db`, liens matériel–énigme et indicateur opérationnel | Données et schéma consultables. Aucun écran de contrôle. | Un préparateur enregistre une conformité et un défaut puis retrouve les deux décisions. |
| Responsable d’équipe | Le modèle de données récent relie responsable, séance, réservation et mallette. Consignes et solutions disponibles. | Relations et données sources uniquement. | Le responsable voit son dossier et ses aides puis retrouve sa confirmation datée. |

### Inventaire du code réutilisable

| Élément | Travail déjà effectué | Limite actuelle |
|---|---|---|
| [Entrée PHP](../app/public/reservation.php) | Transmet GET et POST, prépare la vue et le gabarit | Aucun objet d’accès aux données injecté |
| [Contrôleur](../app/controllers/ReservationController.php) | Gère étapes, erreurs, nouvelle vérification et refus de l’enregistrement | Les étapes avancées nécessitent une dépendance absente |
| [Validateur](../app/models/ReservationValidator.php) | Contrôle de six champs et liste de sept scénarios | Date passée acceptée, équipe et effectif absents |
| [Entité](https://github.com/Gilis-H/G8_Derniere_Minute/blob/6df7590be78261a3f5154b69b8e251d88a422667/app/models/reservation.php) | Regroupe les six valeurs et fournit les accesseurs | Pas de statut, d’identifiants métier ni de persistance |
| [Service](../app/services/reservation_service.php) | Filtre les heures proposées, construit la réservation, délègue sa sauvegarde | Sept horaires fixes et comparaison textuelle des heures |
| [Formulaire](../app/views/VueFormulaire.php) et [gabarit](../app/views/gabarit.php) | Rendu conditionnel et échappement HTML | Message de succès prématuré, lien d’accueil et feuille de style sans cible |
| [Configuration](../app/config/_connection_bd.php) | Fichier de connexion PDO présent | Non utilisé dans le parcours testé |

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

<a id="doc-espace-client"></a>

## Mes réservations

Le schéma existant suffit. Le nom de l’équipe est partagé par toutes les réservations du même client, y compris celles de l’historique. Le compte extranet doit pouvoir modifier Equipe.nom_equipe et les colonnes date_jeu, id_scenario, id_creneau, nb_participants et id_statut de Reservation.

Une demande en attente reste modifiable avant son début. Le client peut annuler une demande en attente ou validée jusqu’à 86 400 secondes avant le début inclus, selon l’heure de Bruxelles. Une modification de date déplace aussi cette échéance. L’historique inclut les séances commencées et les demandes refusées, terminées ou annulées.

Tester avec `php tests/compte.php` et `php tests/preparation.php`. Sur MariaDB, vérifier avec deux comptes que les réservations restent séparées, puis valider une demande à l’accueil pendant que le formulaire de modification est ouvert. L’enregistrement doit être refusé.

[Retour au sommaire](#sommaire)

---

<a id="doc-preparation"></a>

## Préparation des mallettes

### Accès aux pages

Les deux pages nécessitent une identité authentifiée et une connexion MariaDB. Sur l’intranet, utiliser le SSO décrit ci-dessous. Les modifications sont enregistrées dans la base configurée, même après fermeture du navigateur.

En plus du SSO et du filtrage Apache, les pages intranet vérifient l’adresse source du client :

- VLAN 20 (`192.168.20.0/27`) : `accueil.php`
- VLAN 30 (`192.168.30.0/27`) : `responsable.php`
- VLAN 40 (`192.168.40.0/27`) : `preparation.php`

Une page appelée depuis un autre VLAN répond avec le statut HTTP 403.

### Comprendre le MVC

- [Point d’entrée](../app/public/preparation.php) et [configuration](../app/config/preparation.php) préparent session, accès aux données et affichage.
- [Contrôleur](../app/controllers/PreparationController.php) sélectionne la page en GET et traite les quatre actions POST. Le jeton de session protège les écritures. Après succès, une redirection évite le double envoi.
- [Validateur](../app/models/PreparationValidator.php) contrôle la forme des identifiants. [Service](../app/services/preparation_service.php) décide si une création ou une affectation est possible. Il refait les vérifications dans la transaction au moment de l’écriture.
- [Accessoire](../app/models/entities/Accessoire.php) sait si un article est libre, en quantité positive et conforme. [Mallette](../app/models/entities/Mallette.php) vérifie que le contenu comporte des énigmes équipées et que tous les accessoires sont opérationnels. Les classes décrivent les données et leurs règles. Elles ne font aucune requête SQL.
- [Modèle](../app/models/PreparationModele.php) charge les données, construit les objets et écrit en base.
- [Vue Préparation](../app/views/VuePreparation.php) et [vue Responsable](../app/views/VueResponsable.php) affichent le résultat. La seconde est en lecture seule et affiche les séances de l’animateur connecté.

Lance `C:\xampp\php\php.exe tests/preparation.php` pour vérifier localement les règles sur une base SQLite en mémoire initialisée par [le jeu de tests](../tests/preparation.sql).

### Installation MariaDB

Utiliser une **base vide**. Le dossier [scripts/db](scripts/db/) reprend la révision insert_db b0de0e3. Exécuter dans l’ordre creer_base_escape_game.sql, insert_employes.sql et insert_items.sql. L’ancien script à la racine de docs/scripts correspond à une autre version. Ne pas mélanger les deux schémas.

Deux changements sont à reporter dans les diagrammes : Seance.id_mallette devient facultatif jusqu’à confirmation et Mallette.id_scenario indique le thème choisi lors de la création. Une base existante ne sera pas mise à jour par cette installation. Aucun changement n’est appliqué automatiquement au serveur.

Les imports seuls ne créent pas de séances. Il faut des scénarios, créneaux, équipes, réservations validées et séances avec responsable. Le matériel importé commence avec operationnel à 0. Un préparateur doit contrôler puis déclarer conformes les articles concernés dans l’inventaire. Aucun défaut ne doit être levé automatiquement à l’import.

Configurer Apache/Kerberos pour les deux pages, avec REMOTE_USER authentifié sous la forme identifiant@DERNIERE.MINUTE.LAN. Aucun paramètre de formulaire ne fixe l’identité. Le compte court doit correspondre à Employe.id_ad et à la spécialisation Preparateur ou Responsable. Configurer côté serveur PREPARATION_DSN (exemple : mysql:host=127.0.0.1;dbname=escape_game;charset=utf8mb4), PREPARATION_DB_USER et PREPARATION_DB_PASSWORD, hors dépôt. Prévoir lecture des données et permissions pour créer une mallette, affecter les lignes de matériel, modifier leur conformité et associer la séance.

### Hypothèses et limites

- Le stock est commun aux préparateurs. Le créateur est enregistré dans Mallette.id_preparateur. Un préparateur peut inspecter une mallette existante et agir sur le matériel commun.
- Un ajout ou un contrôle isole un seul exemplaire. Si la ligne avait une quantité supérieure à un, le reste conserve ses propriétés dans une nouvelle ligne. Pour compter les exemplaires, additionner les quantités. Les exemplaires portant le même nom pour la même énigme sont interchangeables. L’état 0 ne distingue pas un objet non contrôlé d’un défaut constaté.
- Une mallette valide doit contenir au moins une énigme et un exemplaire conforme de chaque accessoire requis par chaque énigme. Un accessoire indépendant ne remplace jamais le matériel obligatoire. Un défaut sur un accessoire ajouté invalide la mallette.
- Dans « Inspecter », cocher la confirmation et choisir « Supprimer la mallette ». Les accessoires et énigmes sont libérés dans la même transaction, sans changer leur conformité. Toute référence par une séance, même passée, bloque la suppression.
- Les énigmes ne possèdent pas de champ de conformité. Leur disponibilité dépend de tous leurs accessoires requis. Le préparateur choisit le contenu adapté au thème. Il n’existe pas de liste obligatoire d’énigmes par thème.
- Le planning affiche les séances du jour et des jours suivants dont la réservation est validée. Les créneaux sont supposés durer une heure, comme dans le formulaire actuel. La même mallette peut resservir à une autre heure.
- Le thème de création reste indicatif. Toute mallette conforme et libre peut être choisie. [Le script des sélecteurs](../app/public/js/planning.js) recalcule les disponibilités locales à chaque changement. « Recharger le planning » abandonne les choix provisoires et récupère les modifications des autres préparateurs. Le serveur vérifie les changements ensemble sous verrou avant toute écriture.
- Le responsable voit son affectation après rechargement. Un défaut invalide la mallette dans toutes les séances qui lui sont associées. Les contrôles portent sur l’état actuel. L’accès via le vrai domaine AD reste à tester sur l’intranet.

[Retour au sommaire](#sommaire)

---

<a id="doc-planning-js"></a>

## Comprendre planning.js ligne par ligne

[Script original](../app/public/js/planning.js) · [Vue qui fournit le HTML](../app/views/VuePreparation.php) · [Contrôles du serveur](../app/services/preparation_service.php)

**Sur quelle page intervient ce fichier ?** Sur le planning de Préparation. Accueil utilise des formulaires PHP pour changer les statuts. Ses menus ne sont pas gérés par ce script.

### Essai à reproduire

Supposons que la mallette nº 1 soit valide et que les trois séances du même jour commencent sans mallette.

| Action | Séance A, 14 h | Séance B, 14 h | Séance C, 15 h | Compteur |
|---|---|---|---|---|
| Ouvrir la page | Disponible | Disponible | Disponible | 0 |
| Choisir la nº 1 pour A | Sélectionnée | Retirée du menu | Disponible | 1 |
| Remettre A sur « Sans mallette » | Disponible | Disponible | Disponible | 0 |
| Choisir la nº 1 pour B et C | Retirée du menu | Sélectionnée | Sélectionnée | 2 |

Le cas limite se joue ligne 18. Entre 14 h et 14 h 30, l’écart vaut 1 800 secondes, inférieur à 3 600. Entre 14 h et 15 h, il vaut exactement 3 600. La première séance se termine au moment où la suivante commence.

### Lecture du fichier

Les numéros correspondent au fichier source. Les lignes vides 6, 20 et 43 séparent les blocs. Le DOM est la représentation de la page HTML que JavaScript peut lire et modifier dans le navigateur.

#### Retrouver les éléments de la page

**Ligne 1**

```js
// Les choix restent provisoires jusqu'à la confirmation de tout le planning.
```

Commentaire destiné au lecteur. Les changements restent dans le navigateur jusqu’au clic sur « Confirmer les changements ».

**Ligne 2**

```js
const planning = document.querySelector('#planning');
```

document représente la page HTML chargée. querySelector cherche le premier élément correspondant au sélecteur CSS. Le signe # désigne un identifiant. On garde le formulaire dans une constante.

**Ligne 3**

```js
const listes = Array.from(planning.querySelectorAll('select'));
```

Dans ce formulaire, querySelectorAll trouve tous les menus de choix de mallette. Array.from transforme la collection en tableau pour pouvoir utiliser map. Les menus eux-mêmes restent liés à la page.

**Ligne 4**

```js
const catalogue = document.querySelector('#catalogue').content.querySelectorAll('option');
```

Le catalogue est un élément <template>. Son contenu reste invisible. La propriété content donne accès aux options des mallettes valides que PHP y a placées. Elles serviront de modèles.

**Ligne 5**

```js
const duree = Number(planning.dataset.duree);
```

Le HTML fournit data-duree="3600". dataset.duree lit la chaîne "3600" et Number la convertit en nombre de secondes, soit une heure.

#### Mémoriser les choix avant de modifier les menus

**Ligne 7**

```js
function actualiser() {
```

Déclare la fonction qui reconstruit les choix. À ce stade elle n’est pas encore appelée.

**Ligne 8**

```js
// Lire toutes les sélections avant de reconstruire les options.
```

Le commentaire explique l’ordre des opérations. On relève d’abord toutes les valeurs pour éviter que la reconstruction d’un premier menu ne change les calculs des suivants.

**Ligne 9**

```js
const choix = listes.map(liste => ({
```

map fabrique un tableau à partir des menus. La fonction fléchée reçoit un menu nommé liste et retourne un objet. Les parenthèses autour des accolades indiquent qu’on retourne directement cet objet.

**Ligne 10**

```js
liste,
```

Raccourci de liste: liste. L’objet garde une référence au menu HTML pour le modifier plus tard.

**Ligne 11**

```js
debut: Number(liste.dataset.debut),
```

data-debut contient la date et l’heure de début en secondes depuis le 1er janvier 1970 (timestamp Unix). La date est donc prise en compte, même pour deux séances à la même heure.

**Ligne 12**

```js
valeur: liste.value
```

value est la valeur de l’option sélectionnée. Elle contient un identifiant sous forme de texte, par exemple "2", ou "0" pour « Sans mallette ».

**Ligne 13**

```js
}));
```

Ferme l’objet, les parenthèses de la fonction fléchée et l’appel à map. Le tableau choix contient maintenant une entrée par séance.

**Ligne 14**

```js
let modifications = 0;
```

let déclare un compteur modifiable. Il repart de zéro à chaque recalcul, car on compte les séances différentes de leur état enregistré, pas les clics.

#### Identifier les mallettes occupées

**Ligne 15**

```js
for (const ligne of choix) {
```

La boucle for…of prend chaque entrée du tableau choix à tour de rôle. On appellera celle en cours « la ligne courante ».

**Ligne 16**

```js
const {liste, debut, valeur} = ligne;
```

La déstructuration extrait les trois propriétés de la ligne dans des constantes locales. Écrire debut revient désormais à lire ligne.debut.

**Ligne 17**

```js
const occupees = new Set(choix
```

Un Set est un ensemble sans doublons. On va le remplir avec les valeurs sélectionnées sur les autres séances qui se chevauchent.

**Ligne 18**

```js
.filter(autre => autre !== ligne && Math.abs(autre.debut - debut) < duree)
```

filter garde une autre séance si les deux conditions reliées par && sont vraies. !== exclut la ligne courante. Math.abs donne l’écart positif entre les débuts, quel que soit leur ordre. Le signe < autorise un écart exactement égal à la durée.

**Ligne 19**

```js
.map(autre => autre.valeur));
```

map ne garde que les valeurs des menus retenus. Le Set peut contenir "0" si une séance est libre. Cela ne bloque jamais « Sans mallette », ajouté séparément ligne 21.

#### Reconstruire les options de chaque séance

**Ligne 21**

```js
const options = [new Option('Sans mallette', '0')];
```

Crée le tableau des futures options. new Option prend le texte visible et la valeur envoyée au serveur. Le choix "0" reste toujours possible pour libérer une mallette.

**Ligne 22**

```js
const invalide = liste.querySelector('[data-invalide]');
```

Cherche dans ce menu une option marquée data-invalide par PHP. Elle peut représenter une mallette déjà affectée qui ne satisfait plus les contrôles. Sans résultat, querySelector renvoie null.

**Ligne 23**

```js
if (invalide && valeur === invalide.value) {
```

Vérifie que cette option existe et reste sélectionnée. Grâce à &&, JavaScript ne lit pas invalide.value si invalide vaut null.

**Ligne 24**

```js
options.push(invalide);
```

push ajoute cette option à la liste pour que le préparateur voie le problème et puisse remplacer la mallette.

**Ligne 25**

```js
}
```

Fin de la condition. Une fois l’option invalide abandonnée, elle ne revient pas parmi les choix proposés lors de ce recalcul.

**Ligne 26**

```js
for (const modele of catalogue) {
```

Parcourt chaque option du catalogue commun de mallettes valides.

**Ligne 27**

```js
if (!occupees.has(modele.value) || modele.value === valeur) {
```

has teste l’appartenance au Set. ! inverse le résultat et || signifie « ou ». On garde une mallette libre ou la valeur déjà choisie sur cette ligne. Si un conflit préexiste, ce test préserve le choix visible sans garantir que le serveur l’acceptera.

**Ligne 28**

```js
options.push(modele.cloneNode(true));
```

cloneNode(true) copie l’option et son contenu, notamment son texte. Chaque menu reçoit sa propre copie. Réutiliser le même élément HTML le déplacerait d’un menu à l’autre.

**Ligne 29**

```js
}
```

Fin de la condition d’ajout.

**Ligne 30**

```js
}
```

Fin de la boucle du catalogue. Toutes les options de cette séance sont prêtes.

**Ligne 31**

```js
liste.replaceChildren(...options);
```

replaceChildren remplace les anciennes options du menu. Les trois points déplient le tableau en arguments séparés, comme si on passait chaque option à la main.

**Ligne 32**

```js
liste.value = valeur;
```

Rétablit la valeur relevée ligne 12 après remplacement des options. Le menu garde ainsi le choix du préparateur.

#### Signaler les changements

**Ligne 33**

```js
const modifiee = valeur !== liste.dataset.initial;
```

Compare la valeur sélectionnée avec data-initial, fournie par PHP lors du chargement. Les deux valeurs sont des chaînes. Si elles diffèrent, modifiee vaut true.

**Ligne 34**

```js
const section = liste.closest('section');
```

closest remonte dans le HTML jusqu’à la section contenant ce menu. Cela permet de modifier les messages de cette séance uniquement.

**Ligne 35**

```js
section.querySelector('[data-enregistre]').hidden = modifiee;
```

La propriété hidden masque le bloc de l’affectation enregistrée lorsque le choix a changé.

**Ligne 36**

```js
section.querySelector('[data-modification]').hidden = !modifiee;
```

Le point d’exclamation inverse le booléen. Le message « Modification à confirmer » devient visible uniquement quand la sélection diffère de sa valeur initiale.

**Ligne 37**

```js
if (modifiee) modifications++;
```

Si la ligne a changé, ++ ajoute un au compteur. Deux changements successifs sur une même séance comptent au maximum pour une séance modifiée.

**Ligne 38**

```js
}
```

Fin de la boucle des séances. Le compteur est maintenant complet.

**Ligne 39**

```js
planning.querySelector('button').disabled = modifications === 0;
```

La comparaison stricte === produit un booléen. Si le compteur vaut zéro, disabled vaut true et le bouton de confirmation est désactivé.

**Ligne 40**

```js
planning.querySelector('[aria-live]').textContent = modifications
```

Trouve la zone de résumé aria-live="polite". textContent y écrit du texte simple. La mise à jour peut être annoncée par un lecteur d’écran.

**Ligne 41**

```js
? 'Séances modifiées : ' + modifications : '';
```

L’opérateur ternaire choisit entre deux textes. Si le compteur est positif, + assemble le libellé et le nombre. À zéro, la chaîne vide efface le message.

**Ligne 42**

```js
}
```

Fin de la fonction actualiser. Aucun envoi HTTP n’a eu lieu.

#### Déclencher le calcul

**Ligne 44**

```js
planning.addEventListener('change', actualiser);
```

Enregistre un écouteur sur le formulaire. L’événement change d’un menu remonte au formulaire, qui appelle actualiser. On passe le nom de la fonction sans parenthèses pour qu’elle soit appelée au moment de l’événement.

**Ligne 45**

```js
window.addEventListener('pageshow', actualiser);
```

pageshow relance le calcul à l’affichage de la page, y compris au retour via le bouton Précédent si le navigateur restaure la page depuis son cache.

**Ligne 46**

```js
actualiser();
```

Les parenthèses exécutent immédiatement actualiser. Le script chargé avec defer dispose déjà du formulaire HTML. Au premier affichage, pageshow peut entraîner un second calcul, sans enregistrer quoi que ce soit.

### À retenir pour la défense orale

**Que se passe-t-il quand je confirme ?** Le navigateur envoie le formulaire en POST avec l’ancienne et la nouvelle valeur de chaque séance. Le [contrôleur](../app/controllers/PreparationController.php) vérifie le jeton et le [validateur](../app/models/PreparationValidator.php) isole les changements. Le service vérifie le planning final avant que le [modèle](../app/models/PreparationModele.php) écrive dans MariaDB.

**Deux préparateurs voient-ils les changements de l’autre en direct ?** Non. Le script recalcule les choix de sa propre page. Il faut recharger le planning pour récupérer les affectations enregistrées ailleurs. Ce rechargement abandonne les choix provisoires.

**Pourquoi refaire les contrôles côté serveur ?** Un autre préparateur a pu confirmer entre-temps. Le serveur relit les données sous verrou et peut refuser toute la modification si la mallette est occupée ou défectueuse.

[Retour au sommaire](#sommaire)

---

<a id="doc-guide-oral-mvc"></a>

## Dernière Minute · Guide de défense du site web

**Fil conducteur** — Comment une lampe UV passe-t-elle de l’inventaire du préparateur à la fiche du responsable d’équipe ?

1. [Repérer le MVC](#1-repérer-le-mvc)
2. [Lire les classes PHP](#2-lire-les-classes-php)
3. [Suivre une affectation](#3-suivre-une-affectation)
4. [Expliquer les requêtes SQL](#4-expliquer-les-requêtes-sql)
5. [Préparer la démonstration](#5-préparer-la-démonstration)

### 1. Repérer le MVC

| Partie | Question à laquelle elle répond | Exemple du projet |
|---|---|---|
| Modèle | Quelles données lire ou enregistrer ? | [PreparationModele](../app/models/PreparationModele.php) interroge la base avec PDO et construit les objets. |
| Vue | Que voit l’utilisateur ? | [VuePreparation](../app/views/VuePreparation.php) produit les formulaires. [VueResponsable](../app/views/VueResponsable.php) affiche les séances et les fiches d’aide. |
| Contrôleur | Quelle action la requête demande-t-elle ? | [PreparationController](../app/controllers/PreparationController.php) distingue consultation, création, contrôle, suppression et confirmation. |

Le [service](../app/services/preparation_service.php) regroupe les règles métier qui impliquent plusieurs objets, comme le contrôle des horaires. Le [validateur](../app/models/PreparationValidator.php) vérifie la forme des données reçues. Le [gabarit](../app/views/gabarit.php) fournit le cadre HTML commun.

#### Les parcours réellement implémentés

- [Réservation](../app/public/reservation.php) appelle son propre contrôleur, puis transmet le résultat à la vue du formulaire.
- [Préparation](../app/public/preparation.php) crée le modèle, le service et le contrôleur. Le contrôleur renvoie les données de la page ou une instruction de redirection.
- [Responsable](../app/public/responsable.php) appelle directement le modèle en lecture seule. Le point d’entrée assure ici le travail d’un petit contrôleur.
- **Accueil du personnel** fait partie des quatre interfaces prévues. Aucun point d’entrée dédié n’apparaît actuellement dans `app/public`.

**Question du jury — Pourquoi deux vues pour les mêmes données ?** Le préparateur doit pouvoir changer les affectations. Le responsable doit retrouver rapidement son équipe et les solutions. Les deux utilisent la même définition d’une mallette valide.

### 2. Lire les classes PHP

#### De la classe à l’objet

Extrait de [Accessoire.php](../app/models/entities/Accessoire.php).

```php
final readonly class Accessoire
{
    public function __construct(
        public int $id,
        public string $nom,
        public int $quantite,
        public bool $operationnel,
        public ?int $enigme,
        public ?int $mallette
    ) {}

    public function disponible(): bool
    {
        return $this->mallette === null && $this->operationnel && $this->quantite > 0;
    }
}
```

Exemple pédagogique avec des valeurs fictives.

```php
$lampe = new Accessoire(8, 'Lampe UV', 1, true, 2, null);
$libre = $lampe->disponible(); // true
```

| Écriture | Sens dans cet exemple |
|---|---|
| `class`, `new` | La classe définit une structure. `new` en crée une instance en mémoire et appelle `__construct`. Aucune ligne SQL n’est créée. |
| `public int $id` dans le constructeur | PHP déclare la propriété et lui affecte l’argument reçu. Cette promotion des propriétés explique le corps vide du constructeur. |
| `int`, `string`, `bool`, `?int` | Entier, texte, booléen et entier acceptant aussi `null`. La lampe est liée à l’énigme 2 et reste sans mallette. |
| `final` | Interdit de créer une sous-classe avec `extends Accessoire`. Appliqué à une méthode, interdit sa redéfinition. |
| `readonly` | Empêche de réaffecter les propriétés initialisées. Après un changement en base, le modèle reconstruit les objets à la prochaine lecture. |
| `function`, `: bool`, `return` | Déclarent ici une méthode, indiquent son type de résultat et renvoient le résultat. `: void` indique qu’aucune valeur n’est renvoyée. |
| `->`, `$this` | On appelle la méthode sur la lampe. Dans cette méthode, `$this` désigne cette lampe. |
| `===`, `&&`, `>` | Comparaison stricte, ET logique, comparaison numérique. Les trois conditions doivent être vraies. |

#### Encapsulation et relations entre objets

[Mallette](../app/models/entities/Mallette.php) contient des objets Accessoire. Sa méthode publique `valide()` consulte une propriété privée `$requis`. La vue peut demander le résultat sans reproduire le calcul.

- `public` autorise l’accès extérieur. `private` réserve l’accès à la classe qui déclare le membre. `protected` étend cet accès à la hiérarchie d’héritage.
- Une mallette **contient** des accessoires. L’héritage exprimerait « est un type de ». Le lien entre ces deux classes est donc une association.
- Repères théoriques pour le jury — `abstract` interdit l’instanciation directe d’une classe. Une `interface` décrit un contrat qu’une classe accepte avec `implements`. Ces mécanismes ne sont pas utilisés entre Mallette et Accessoire.

**Question du jury — Une lampe indisponible peut-elle faire partie d’une mallette valide ?** Oui. Dès qu’elle est affectée, elle est indisponible pour une autre mallette. Elle reste utilisable dans la sienne tant qu’elle fonctionne et que sa quantité est positive.

#### Injection de dépendances

```mermaid
classDiagram
    PreparationController --> PreparationService
    PreparationController ..> PreparationValidator : vérifie les entrées
    PreparationService --> PreparationModele
    PreparationModele --> PDO
    PreparationModele ..> Mallette : construit
    PreparationModele ..> Accessoire : construit
    Mallette "0..1" --> "0..*" Accessoire : contient
```

Le diagramme montre aussi les mallettes incomplètes que le modèle peut lire. Pour être valide, une mallette doit contenir au moins une énigme et tout son matériel.

```php
$modele = new PreparationModele($bd, $login);
$controleur = new PreparationController(new PreparationService($modele));
```

Le point d’entrée fournit à chaque objet le collaborateur dont il a besoin. Le contrôleur reçoit un service, le service reçoit un modèle et le modèle reçoit une connexion. Les [tests](../tests/preparation.php) peuvent ainsi fournir une base SQLite en mémoire sans toucher à MariaDB.

### 3. Suivre une affectation

#### Avant la confirmation

Le [script du planning](../app/public/js/planning.js) recalcule les choix disponibles dès qu’un sélecteur change. Si la mallette 1 est choisie à 14 h, elle disparaît des autres séances simultanées. Choisir « Sans mallette » la libère dans les autres listes. Ces changements restent locaux jusqu’à la confirmation.

Le service fixe la durée à `public const DUREE_SECONDES = 3600;`. Dans la classe, `self::DUREE_SECONDES` lit cette constante. Deux débuts espacés de 59 minutes sont incompatibles pour une même mallette. À 60 minutes, la réutilisation est permise. Le thème de création reste indicatif.

#### À la réception du formulaire

```php
$fiche = $controleur->traiter($_SERVER['REQUEST_METHOD'], $_GET, $_POST, $jeton);
```

| Outil | Utilisation |
|---|---|
| `$_GET` et `??` | `$get['page'] ?? 'seances'` ouvre le planning si aucune page n’est indiquée. |
| `$_POST` et `switch` | Le champ `action` détermine le traitement demandé. |
| `$_SESSION` et `hash_equals()` | Le contrôleur compare le jeton du formulaire à celui de la session avant une modification. |
| `PreparationValidator::id('8')` | Cette méthode `static` s’appelle sur la classe sans instance. Elle accepte une entrée de type `mixed`, vérifie sa représentation et renvoie l’entier 8. Elle refuse notamment `'0'` et `'08'`. |
| `header()` et `exit` | Après succès, une réponse HTTP 303 demande au navigateur de revenir en GET. Actualiser la page ne renvoie pas le formulaire. |

**Pourquoi revérifier le planning en PHP ?** Un autre préparateur a pu confirmer entre-temps. Le service compare l’ancienne affectation envoyée à celle de la base, applique tous les choix en mémoire puis vérifie le planning final. Cela permet de permuter deux mallettes en une seule confirmation.

#### Du côté du responsable

La vue affiche « En attente de préparation » sans mallette. Si un accessoire est défectueux, l’affectation reste enregistrée et une alerte remplace le contenu. Lorsque la mallette est valide, la vue affiche les quantités et les fiches d’aide dépliables avec consigne et solution.

```php
<?php foreach ($m->accessoires as $a): ?>
    <p><?= texte($a->nom) ?> × <?= $a->quantite ?></p>
<?php endforeach ?>
```

`foreach` parcourt un objet à la fois. `<?=` affiche une valeur. La fonction [texte()](../app/config/preparation.php) utilise `htmlspecialchars()` pour afficher les caractères spéciaux comme du texte HTML. Le nom stocké reste inchangé.

### 4. Expliquer les requêtes SQL

#### Identifier l’employé avec PDO

```php
$role = $responsable ? 'Responsable' : 'Preparateur';
$q = $bd->prepare("SELECT id_employe FROM Employe JOIN $role USING(id_employe) WHERE id_ad = ?");
$q->execute([$login]);
$this->employe = (int)$q->fetchColumn();
```

PDO est l’interface PHP utilisée pour communiquer avec la base. L’opérateur ternaire choisit entre deux noms de tables fixes. `USING` relie les colonnes de même nom. `prepare()` réserve une place pour le login, `execute()` fournit sa valeur et `fetchColumn()` lit la première colonne. Sans correspondance, le modèle refuse l’accès.

**Pourquoi ne pas utiliser un second `?` pour la table ?** Un paramètre SQL représente une valeur. Le nom de table doit provenir d’un choix maîtrisé par le code.

#### Retrouver les équipes du planning

Version raccourcie de la requête du modèle, avec le filtre du responsable représenté par un paramètre pour l’exercice.

```sql
SELECT s.id_seance, e.nom_equipe, r.date_jeu, c.heure_debut
FROM Seance s
JOIN Reservation r ON s.id_reservation = r.id_reservation
JOIN Equipe e ON e.id_equipe = r.id_equipe
JOIN Statut t ON t.id_statut = r.id_statut
JOIN Creneau c ON c.id_creneau = r.id_creneau
WHERE t.nom = 'validee' AND r.date_jeu >= CURRENT_DATE
  AND s.id_responsable = ?
ORDER BY r.date_jeu, c.heure_debut, s.id_seance;
```

- Les alias raccourcissent les noms. Chaque `JOIN ... ON` retrouve la ligne liée grâce aux clés. Le nom de l’équipe reste dans `Equipe`.
- `WHERE` filtre les lignes. Le préparateur consulte le même planning sans la condition sur le responsable. Une séance de 14 h reste visible à 16 h si la réservation reste validée, car le filtre compare les dates.
- `ORDER BY` classe les résultats. `fetchAll(PDO::FETCH_ASSOC)` fournit des lignes indexées par nom de colonne. `array_column($seances, null, 'id_seance')` permet ensuite de retrouver une séance par son identifiant.

#### Enregistrer sans laisser un planning partiel

```php
$this->bd->prepare('UPDATE Seance SET id_mallette = ? WHERE id_seance = ?')
    ->execute([$mallette, $seance]);
```

`SET` indique la nouvelle affectation. `WHERE` cible la séance. La valeur SQL `NULL` retire l’affectation. Le validateur traduit en `null` le choix « Sans mallette » envoyé sous forme de chaîne `'0'`.

| Étape du modèle | Effet |
|---|---|
| `beginTransaction()` | Regroupe les opérations à valider ensemble. |
| `SELECT ... FOR UPDATE` | Sur MariaDB, verrouille les lignes lues pendant la transaction pour coordonner les écritures concurrentes. |
| `commit()` | Valide toutes les modifications. |
| `catch (Throwable $e)`, `rollBack()`, `throw` | En cas d’échec, annule les écritures de la transaction puis transmet l’erreur à l’appelant. |

**Que devient un lot de trois lampes si on en prend une ?** Le modèle utilise `INSERT ... SELECT` pour conserver les deux restantes dans une autre ligne et ramène la ligne sélectionnée à une unité. Lors d’une suppression, il libère les accessoires et énigmes avant le `DELETE`. Une mallette encore référencée par une séance ne peut pas être supprimée.

### 5. Préparer la démonstration

Sur une base de test, suivre le [guide de préparation](#doc-preparation). Utiliser deux sessions du domaine avec des employés de test autorisés. Les écritures touchent la base configurée.

1. Ouvrir Préparation avec un préparateur et Responsable avec un responsable dans leurs sessions respectives. Choisir une séance affectée à ce responsable. Les [séances de test](scripts/db/insert_seances_test.sql) sont réparties entre deux responsables.
2. Contrôler le matériel. Une énigme doit disposer d’au moins un accessoire et d’un exemplaire conforme de chaque matériel requis, identifié par son nom. Pour le message invisible, montrer le cas de la lampe UV et du stylo.
3. Créer une mallette, la choisir à 14 h et observer l’autre sélecteur de 14 h. Confirmer puis recharger la page Responsable.
4. Signaler un défaut sur un accessoire de cette mallette. Recharger la fiche et montrer l’alerte. Rétablir l’état initial du matériel de test.

**Limites à annoncer** — Le responsable consulte les données après rechargement. L’affectation est confirmée par le préparateur. Le bouton de confirmation propre au responsable reste à développer. Vérifier le SSO sur un poste du domaine.

Pour rejouer les contrôles automatisés depuis la racine du dépôt sous Windows, exécuter la commande suivante.

```powershell
C:\xampp\php\php.exe tests\preparation.php
```

[Retour au sommaire](#sommaire)

---

<a id="doc-readme"></a>

## Dernière Minute sur AlmaLinux 9

Après l'installation des sites et de MySQL, consulter [Sauvegarde quotidienne et restauration](#doc-sauvegardes).

Ce guide prépare un serveur **dédié et neuf** avec systemd, Apache, PHP-FPM, MySQL et firewalld. Les scripts installent des pages de test. L'application MVC sera transférée plus tard. Le SSO Kerberos protège uniquement l'intranet. Lire aussi [le guide Active Directory](#doc-sso).

### 1. Vérifier les paramètres

| Paramètre | Valeur prévue |
|---|---|
| AlmaLinux | 192.168.10.2/29, passerelle 192.168.10.1 |
| Windows Server AD et DNS | 192.168.10.3 |
| Intranet | https://intranet.derniere.minute.lan |
| Extranet | https://extranet.derniere.minute.lan |
| Intranet autorisé | VLAN 20, 30, 40 en /27 et utilisateur du domaine |
| SSH et SCP | TCP 22 depuis le poste d'administration IPv4 |
| HTTPS | TCP 443 depuis les réseaux routés vers le serveur |
| MySQL | socket Unix local uniquement |

Les deux noms web sont proposés. Vérifier [config.sh](scripts/linux/config.sh) et le domaine AD **avant** de lancer les scripts. Les trois /27 incluent aussi les équipements fixes. Pour limiter davantage, ajuster RESEAUX_INTERNES avec les adresses réellement autorisées. Le plan ne désigne aucun poste d'administration. Utiliser une adresse source stable. Les scripts ne modifient ni IP, ni passerelle, ni DNS du serveur.

Créer dans le DNS Windows deux enregistrements A, `intranet` et `extranet` dans la zone `derniere.minute.lan`, vers 192.168.10.2. Si cette zone n'existe pas, choisir deux noms dans une zone administrée et adapter config.sh. Les noms .lan sont destinés au laboratoire. Une publication Internet demande un domaine public, un certificat reconnu et un routage adapté. Ne pas exposer l'intranet par un proxy qui masque l'adresse source.

### 2. Transférer les fichiers depuis Windows par SCP

Prérequis côté serveur : un compte Linux avec sudo, SSH actif sur le port 22, accès à la console de la VM, dépôts AlmaLinux disponibles, SELinux actif. Garder une session ouverte pour les tests. Depuis **PowerShell à la racine du dépôt**, remplacer le nom de compte.

```powershell
$serveur = "moncompte@192.168.10.2"
Get-Command ssh, scp
Test-NetConnection 192.168.10.2 -Port 22
ssh $serveur "mkdir -p ~/dm/scripts"
scp -r .\docs\scripts\linux .\docs\scripts\db "${serveur}:dm/scripts/"
ssh $serveur "ls -l ~/dm/scripts/linux ~/dm/scripts/db"
```

À la première connexion, comparer l'empreinte affichée avec celle obtenue sur la console du serveur par `ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub` pour la clé ED25519. Ne jamais coller le mot de passe dans la commande.

- `scp` prend d'abord la source puis la destination. Le chemin après les deux-points est relatif au dossier personnel si aucune barre initiale n'est présente.
- `-r` copie un dossier et son contenu. `-P 22` indique le port SCP. Pour SSH, l'option est `-p 22`.
- Pour remplacer seulement la configuration avant installation, utiliser `scp .\docs\scripts\linux\config.sh "${serveur}:dm/scripts/linux/"`.
- Pour récupérer le certificat **public** après l'étape 4, utiliser `scp "${serveur}:sites.crt" .\sites.crt`. Ne jamais récupérer la clé privée.

### 3. Restreindre l'administration

Ouvrir une session avec `ssh $serveur`. Sous **AlmaLinux**, contrôler le contenu transféré avant sudo. Le pare-feu suppose une interface en zone public standard. Vérifier les règles existantes et l'accès console avant toute modification. Sur une machine déjà configurée, sauvegarder la configuration et adapter les scripts.

```bash
cd ~/dm/scripts/linux
sed -i 's/\r$//' *.sh
for f in *.sh; do bash -n "$f" || exit 1; done
cat config.sh
echo "$SSH_CONNECTION"
sudo bash 01_pare_feu.sh "$SSH_CONNECTION"
```

Le premier passage autorise l'adresse du poste vue par le serveur. Vérifier qu'elle correspond bien au poste d'administration et non à une passerelle NAT partagée. Ouvrir **une deuxième session SSH** depuis ce même poste. Après connexion réussie, exécuter dans celle-ci les commandes suivantes.

```bash
cd ~/dm/scripts/linux
sudo bash 01_pare_feu.sh "$SSH_CONNECTION" confirmer
sudo firewall-cmd --get-active-zones
sudo firewall-cmd --zone=public --list-all
sudo firewall-cmd --permanent --zone=public --list-all
```

Le second passage restreint SSH et SCP, retire les services généraux ssh, cockpit, http et mysql de la zone public et conserve HTTPS. Vérifier une troisième connexion avant de fermer les précédentes. Les autres règles préexistantes, zones et anciennes autorisations nominatives sont conservées. Les vérifier en cas de changement de poste. En cas de perte d'accès, utiliser la console de la VM pour rétablir temporairement SSH avec `sudo firewall-cmd --zone=public --add-service=ssh --timeout=10m` **après** retrait de la règle de rejet DM_SSH via `sudo firewall-cmd --zone=public --remove-rich-rule='rule priority=-90 service name=ssh log prefix="DM_SSH " limit value="5/m" reject'`. Corriger l'adresse, relancer les deux étapes, puis vérifier les règles permanentes.

### 4. Installer les services et la base

```bash
cd ~/dm/scripts/linux
sudo bash 02_services.sh
sudo bash 03_sites.sh
sudo bash 04_base.sh
sudo install -m 0644 /etc/pki/tls/derniere-minute/sites.crt "$HOME/sites.crt"
sudo bash 06_verifier.sh
```

- Le script 02 installe MariaDB depuis les dépôts AlmaLinux, ainsi que `acl` et `rsync`. Les commandes SQL supposent un accès administrateur local via `sudo mysql`. Si cet accès exige un mot de passe, configurer le client administrateur local de façon protégée. Ne jamais mettre de secret dans Git.
- Le script 03 réserve le port 443 aux deux hôtes, sauvegarde le fichier SSL standard sous `/etc/httpd/conf.d/ssl.conf.dm-original` et génère un certificat de test de 90 jours si aucun certificat n'est fourni. Il crée les dossiers de session privés, accorde l'ACL de traversée au parent et conserve les directives `env[]` des pools lors d'une relance. Les fichiers de pool sont protégés en mode 0600. Vérifier le certificat avant toute confiance; pour les postes du domaine, préférer un certificat émis par votre autorité interne avec les deux noms DNS dans les SAN. Installer la chaîne PEM dans `/etc/pki/tls/derniere-minute/sites.crt` et sa clé dans `sites.key` (root, 0600). Ne jamais distribuer cette clé ni versionner les secrets des pools.
- Le script 04 lit les fichiers de `../db` dans l'ordre création, objets, employés, options de réservation. Résultat attendu : 35 employés, 11 énigmes, 15 accessoires, 7 scénarios et 7 créneaux. Il refuse toute base `escape_game` existante, y compris un import partiel. Examiner les erreurs et sauvegarder avant toute reprise. Les migrations ne sont pas exécutées.
- Après import, le script 04 génère localement un mot de passe aléatoire, crée `dm_app` avec des droits limités à `escape_game` et configure `DB_USER`/`DB_PASSWORD` dans les deux pools PHP-FPM protégés en mode 0600. Il ne révèle ni n'enregistre le mot de passe dans le dépôt. Configurer séparément les variables `PREPARATION_*` nécessaires dans `dm-intranet`. Le connecteur refuse le compte `root`.
- Suivre ensuite [le guide SSO](#doc-sso) pour le script 05. L'intranet refuse tout accès tant que la règle SSO n'est pas installée. Le script 06 peut être relancé après activation.
- Les commandes réellement utilisées pour le dernier déploiement et les contrôles sont consignées dans [le journal Linux](../journaux/linux.txt). Le remplacement de l'application a été fait directement avec `rsync`, pas avec un script de mise en production.

### 5. Contrôler et journaliser

| Essai | Résultat attendu |
|---|---|
| Extranet depuis un poste routé | Page de test, HTTP 200 |
| Intranet avant activation ou depuis un réseau non autorisé | HTTP 403 |
| Intranet depuis un VLAN autorisé sans ticket après activation | HTTP 401 avec Negotiate |
| Intranet depuis un poste AD autorisé avec ticket valide | HTTP 200 et identité dans le journal |
| Port 22 depuis une autre adresse après confirmation | Connexion refusée |
| Ports 3306 et 33060 depuis un autre poste | Inaccessibles |

Depuis Windows, tester les noms avec `Resolve-DnsName intranet.derniere.minute.lan -Server 192.168.10.3` et l'équivalent extranet. Tester les ports avec `Test-NetConnection 192.168.10.2 -Port 3306`. Les scripts n'installent pas de service SSH s'il est absent.

```bash
sudo journalctl -u sshd -u mysqld -u php-fpm -u httpd --since today
sudo journalctl -k --grep='DM_SSH|DM_REFUS' --since today
sudo tail -n 25 /var/log/httpd/dm-*-access.log
sudo tail -n 25 /var/log/httpd/dm-*-error.log
sudo tail -n 25 /var/log/mysqld.log
sudo ausearch -m AVC -ts recent
```

Les accès web indiquent IP, heure, utilisateur authentifié, méthode, chemin, statut et taille. Les paramètres de requête sont exclus. Les refus réseau sont limités à cinq messages par minute et par règle. Conserver ces journaux sur le serveur, limiter leur accès et vérifier la rotation dans `/etc/logrotate.d/httpd`. Ne pas placer de secret dans les URL, les captures ni les journaux de projet.

### 6. Déployer l'application MVC plus tard

Depuis PowerShell, préparer une copie nettoyée des fichiers, sans secrets, journaux, dépôt Git ou sauvegardes. Copier chaque application dans une zone temporaire distincte.

```powershell
ssh $serveur "mkdir -p ~/dm/livraison/intranet ~/dm/livraison/extranet"
scp -r .\app\public .\app\controllers .\app\models .\app\views .\app\config "${serveur}:dm/livraison/intranet/"
```

Après sauvegarde de la version déjà publiée, déployer uniquement les dossiers contrôlés. Exemple pour l'intranet, à adapter pour l'extranet avec sa propre application.

```bash
cd ~/dm/livraison/intranet
test -f public/index.php && sudo cp -R public controllers models views config /var/www/derniere-minute/intranet/
sudo restorecon -RF /var/www/derniere-minute/intranet
```

Seul `public/` est exposé. L'index PHP est prioritaire sur la page de test. Le transfert ne supprime pas les anciens fichiers. Les pools PHP tournent sous `dm-intranet` et `dm-extranet`. Les fichiers applicatifs doivent être lisibles par le pool concerné, les ressources publiques par Apache. Créer ultérieurement un utilisateur SQL local par application avec les seuls droits nécessaires. Utiliser le socket Unix MySQL et conserver les secrets hors du dépôt et de public/. Les règles de réécriture MVC dépendront du routeur retenu.

### Références

[Manuel SCP](https://man.openbsd.org/scp) · [Règles firewalld](https://firewalld.org/documentation/man-pages/firewalld.richlanguage.html) · [Contrôle IP Apache](https://httpd.apache.org/docs/2.4/mod/mod_authz_host.html) · [MySQL sous Enterprise Linux 9](https://docs.redhat.com/en/documentation/red_hat_enterprise_linux/9/html/configuring_and_using_database_servers/assembly_using-mysql_configuring-and-using-database-servers)

[Retour au sommaire](#sommaire)

---

<a id="doc-sso"></a>

## Authentification unique de l'intranet avec Active Directory

Un employé ouvre sa session Windows. Lorsqu'il visite l'intranet, son navigateur demande au contrôleur de domaine un ticket Kerberos pour le service HTTP. Apache valide ce ticket avec une clé de service locale. Il n'a pas besoin du mot de passe de l'employé. L'extranet garde son mécanisme d'authentification distinct.

La politique accepte les utilisateurs authentifiés du domaine configuré depuis les trois VLAN internes. Aucun groupe AD particulier n'est requis. Elle ne donne aucun droit de préparation ou d'animation dans le MVC.

### 1. Vérifications sur Windows Server

Le DNS et contrôleur indiqué est 192.168.10.3. Vérifier le domaine réel avec PowerShell et le module ActiveDirectory.

```powershell
$ad = Get-ADDomain
$ad | Select-Object DNSRoot, NetBIOSName
$site = "intranet.derniere.minute.lan"
$realm = $ad.DNSRoot.ToUpperInvariant()
Resolve-DnsName $site -Server 192.168.10.3
Resolve-DnsName "_kerberos._tcp.$($ad.DNSRoot)" -Type SRV -Server 192.168.10.3
setspn.exe -F -Q "HTTP/$site"
```

**Utiliser DNSRoot comme valeur de DOMAINE_AD dans config.sh.** Le nom fourni est `www.derniere.minute.lan`. Si DNSRoot renvoie `derniere.minute.lan`, corriger cette valeur avant d'activer le SSO. Le nom du site doit correspondre exactement au nom demandé par le navigateur, au certificat et au SPN. Le SPN commence par HTTP même en HTTPS.

Vérifier que les postes du domaine utilisent le DNS AD, que le serveur résout les noms internes et que les horloges sont synchronisées (`w32tm /query /status` sur Windows et `timedatectl` sur Linux). Le nom de l'intranet doit résoudre vers 192.168.10.2. Utiliser un enregistrement A direct.

### 2. Préparer la clé du service

À faire par l'administrateur AD. Créer un compte de service dédié, par exemple `svc_dm_http`, sans droit d'administration ni ouverture de session interactive. Activer la prise en charge AES 256 pour ce compte. Ne pas utiliser un compte utilisateur existant, un compte machine ou le compte administrateur.

Si la recherche de SPN précédente renvoie déjà un propriétaire, vérifier l'affectation avec l'administrateur avant toute modification. Pour une première installation, utiliser un répertoire temporaire accessible uniquement à l'administrateur et à SYSTEM. Ne jamais travailler dans le dépôt Git.

```powershell
$compte = "$($ad.NetBIOSName)\svc_dm_http"
$cle = Join-Path $env:TEMP "dm-http.keytab"
ktpass.exe /out $cle /princ "HTTP/$site@$realm" /mapuser $compte /mapop add /pass * /crypto AES256-SHA1 /ptype KRB5_NT_PRINCIPAL
if ($LASTEXITCODE -ne 0) { throw "Échec de ktpass" }
setspn.exe -F -Q "HTTP/$site"
```

Saisir le mot de passe réservé au service au prompt. Vérifier qu'un seul compte détient le SPN. La commande ktpass peut changer le mot de passe et les clés du compte. La relancer seulement lors d'une opération coordonnée de renouvellement. Toute modification du secret impose d'installer la nouvelle clé sur Linux.

### 3. Transférer et activer

La keytab est un **secret équivalent à une clé du service**. Utiliser le poste d'administration autorisé par le pare-feu. Si le contrôleur n'est pas ce poste, faire transférer le fichier par l'administrateur via un canal protégé avant SCP et adapter `$cle`. Ne pas ouvrir SSH à tout le VLAN. Depuis la session PowerShell autorisée, vérifier l'empreinte SSH comme décrit dans le [guide principal](#doc-readme).

```powershell
$serveur = "moncompte@192.168.10.2"
ssh $serveur "install -d -m 700 ~/.dm-secrets"
scp $cle "${serveur}:.dm-secrets/dm-http.keytab"
```

Sur AlmaLinux, après 03_sites.sh, vérifier les paramètres puis installer la clé. Cette solution pour Apache ne nécessite pas de joindre tout le serveur au domaine.

```bash
cd ~/dm/scripts/linux
chmod 600 ~/.dm-secrets/dm-http.keytab
sudo bash 05_sso.sh "$HOME/.dm-secrets/dm-http.keytab"
sudo klist -k /etc/httpd/conf/dm-http.keytab
sudo bash 06_verifier.sh
```

Le script vérifie la présence d'un enregistrement Kerberos et du principal attendu. Il installe la clé en mode 0640, propriétaire root et groupe apache. Aucun mot de passe AD n'est stocké dans MySQL. Après validation, retirer les copies temporaires conformément aux procédures de votre groupe. Ne jamais versionner la keytab ni afficher son contenu brut.

### 4. Configurer les postes Windows et tester

1. Déployer la confiance dans le certificat du site via l'autorité interne. Ne jamais désactiver la validation TLS.
2. Sur un poste joint au domaine, ouvrir une session utilisateur. Avec Edge, si nécessaire, définir la stratégie **AuthServerAllowlist** sur `intranet.derniere.minute.lan` uniquement. Contrôler son application dans `edge://policy`. La délégation de credentials n'est pas nécessaire.
3. Demander un ticket et ouvrir le site par son nom complet.

```powershell
klist.exe get HTTP/intranet.derniere.minute.lan
curl.exe --negotiate -u : -I https://intranet.derniere.minute.lan/
```

Le test curl nécessite une version avec Negotiate et SSPI. Le navigateur doit afficher l'intranet sans deuxième saisie. Dans le journal `/var/log/httpd/dm-intranet-access.log`, une première réponse 401 peut précéder le 200 avec l'identité authentifiée. Hors réseau interne, attendre un refus 403. L'extranet ne doit pas demander de ticket Kerberos.

### 5. Raccordement au MVC et diagnostic

Dans l'intranet PHP, lire `$_SERVER['REMOTE_USER']` après validation Apache. Associer explicitement cette identité AD à une fiche employé unique. Les identifiants suggérés du CSV ne constituent pas une preuve d'identité. Tant que le lien est absent, refuser les opérations métier. Ne pas utiliser un en-tête envoyé par le navigateur pour décider des droits.

- 401 répété : vérifier DNSRoot, horloges, SPN, compte de service, validité de la clé et stratégie du navigateur.
- 403 : vérifier l'adresse source vue par Apache, le domaine du ticket et les règles de `/etc/httpd/dm-intranet.inc`.
- 500 : consulter `sudo journalctl -u httpd`, `sudo tail /var/log/httpd/dm-intranet-error.log` et les refus SELinux avec `sudo ausearch -m AVC -ts recent`. Ne pas désactiver SELinux.
- Pour fermer l'intranet en cas de problème, remplacer le contenu de `/etc/httpd/dm-intranet.inc` par `Require all denied`, puis exécuter `sudo httpd -t && sudo systemctl reload httpd`.

[Microsoft ktpass](https://learn.microsoft.com/en-us/windows-server/administration/windows-commands/ktpass) · [Microsoft Edge AuthServerAllowlist](https://learn.microsoft.com/en-us/deployedge/microsoft-edge-browser-policies/authserverallowlist) · [Module Apache GSSAPI](https://github.com/gssapi/mod_auth_gssapi)

[Retour au sommaire](#sommaire)

---

<a id="doc-sauvegardes"></a>

## Sauvegarde quotidienne sur AlmaLinux

Le script 07 crée une archive locale dans `/var/backups/derniere-minute/`. Elle contient le dump MySQL de `escape_game` avec les procédures, événements et déclencheurs, ainsi que les dossiers `intranet/` et `extranet/` de `/var/www/derniere-minute/`. Les comptes du serveur MySQL, les fichiers de configuration système, les certificats et les clés Kerberos situés hors de ces dossiers sont exclus.

### Installation

Prérequis : les deux sites existent, MySQL est démarré et `sudo mysql --protocol=socket escape_game` fonctionne sans saisie interactive. Ne pas mettre de mot de passe dans le script ou la crontab. Prévoir de la place pour le dump temporaire et la nouvelle archive en plus des précédentes.

Depuis PowerShell à la racine du dépôt, remplacer le compte Linux.

```powershell
$serveur = "moncompte@192.168.10.2"
ssh $serveur "mkdir -p ~/dm/scripts/linux"
scp .\docs\scripts\linux\07_sauvegarde.sh .\docs\scripts\linux\08_installer_cron.sh "${serveur}:dm/scripts/linux/"
ssh $serveur
```

Dans la session AlmaLinux, exécuter une fois les commandes suivantes.

```bash
cd ~/dm/scripts/linux
sudo bash 08_installer_cron.sh
sudo systemctl is-active crond
sudo cat /etc/cron.d/dm-backup
sudo ls -lh /var/backups/derniere-minute/
```

L'installateur effectue une première sauvegarde avant de créer la tâche. Il installe ensuite cette [crontab système](https://man7.org/linux/man-pages/man5/crontab.5.html) sans remplacer les autres tâches.

```cron
CRON_TZ=UTC
0 3 * * * root /usr/local/sbin/dm-backup
```

Exécution quotidienne à 03 h UTC, soit 04 h en hiver et 05 h en été à Bruxelles. L'UTC maintient 24 h entre deux déclenchements. La VM doit être allumée à cette heure. Cron ne rattrape pas automatiquement les exécutions manquées. Ne pas dupliquer cette ligne avec `crontab -e`, dont le format ne comprend pas le champ utilisateur.

### Contrôle

```bash
sudo journalctl -t dm-backup --since yesterday
sudo journalctl -u crond --since yesterday
sudo /usr/local/sbin/dm-backup
```

Chaque exécution manuelle compte parmi les **sept dernières archives réussies**. Modifier `conserver` dans le script 07 et relancer 08 pour changer la rétention. Les fichiers de travail et les archives ne sont accessibles qu'à root. Les archives sont compressées, sans chiffrement. Elles peuvent contenir des données personnelles et des secrets applicatifs. Conserver également une copie chiffrée hors du serveur, jamais dans Git.

Le verrou évite deux exécutions simultanées. La rotation suit la vérification gzip et la lecture du sommaire de l'archive. Éviter les déploiements et changements de schéma pendant la sauvegarde. Le [dump transactionnel MySQL](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html) assure la cohérence des tables InnoDB, sans synchroniser les modifications des fichiers web.

### Tester une restauration

Utiliser une **VM de test isolée** avec MySQL compatible, ordonnanceur d'événements désactivé et base de contrôle inexistante. Copier l'archive sélectionnée sur cette VM. Dans un shell administrateur, remplacer le chemin d'exemple.

```bash
sudo -i
set -e
umask 077
archive=/var/backups/derniere-minute/dm-20261216T030000Z.tar.gz
testdir=$(mktemp -d)
gzip -t "$archive"
tar -xzf "$archive" -C "$testdir"
mysql -e 'CREATE DATABASE dm_controle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
mysql dm_controle < "$testdir/escape_game.sql"
mysql dm_controle -e 'SHOW TABLES; SELECT COUNT(*) FROM Employe; SHOW TRIGGERS;'
ls -la "$testdir/intranet/public" "$testdir/extranet/public"
exit
```

Comparer les effectifs et les fichiers à ceux attendus. Ne jamais écraser le site actif pour effectuer ce test. Les procédures peuvent dépendre du compte MySQL qui les a créées. Pour le retour en service, vérifier les comptes, les permissions et les contextes SELinux des dossiers restaurés.

[Retour au sommaire](#sommaire)
