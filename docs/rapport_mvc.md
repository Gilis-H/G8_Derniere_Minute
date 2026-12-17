# Dernière Minute — Analyse du MVC et des quatre parcours

17 décembre 2026 · Branche `web/optimisation_adaptation` · Révision `6df7590`  
[Consulter le bilan des réalisations et des tests](bilan_mvc.md)

## 1. Ce que peut faire un utilisateur aujourd’hui

Un client peut ouvrir le formulaire, choisir une date et un scénario et recevoir des erreurs de saisie. Avec une demande valide, il obtient un message indiquant que le modèle doit être connecté. **Aucune réservation ne peut être enregistrée depuis la page livrée.** Les trois interfaces du personnel ne sont pas présentes dans le code PHP de cette branche. L’accueil dispose déjà d’un diagramme de séquence.

La priorité est de relier le formulaire à MariaDB et de faire apparaître une première demande en attente sur l’écran d’accueil. Cela donnera à l’équipe un parcours vérifiable avant de brancher les deux autres écrans. Les quatre pages peuvent partager les mêmes services sans exposer aux clients les fonctions internes.

## 2. Comment le MVC doit fonctionner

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

## 3. Chemin d’exécution constaté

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
4. [Le service](../app/services/reservation_service.php#L21) attend un objet offrant `trouverCreneauxOccupes(date, scenario)` et `enregistrerSiDisponible(reservation)`. Cet objet vaut actuellement `null`. [L’entité Reservation](../app/models/reservation.php) contient six valeurs, des accesseurs et une conversion en tableau. Lui passer directement cette entité ne fournirait aucune des deux méthodes.
5. Le [contrôle de disponibilité](../app/controllers/ReservationController.php#L77) bloque la recherche. Un POST direct valide est aussi bloqué avant écriture. Si un modèle est fourni, le service soustrait les créneaux occupés aux sept départs horaires de 14 h à 20 h. Le contrôleur revérifie le choix avant de demander l’enregistrement et prévoit de traiter un refus concurrent.
6. [La vue](../app/views/VueFormulaire.php) échappe les champs affichés et prévoit choix, indisponibilité, formulaire détaillé et succès. Son message de succès annonce une réservation confirmée, alors que le métier impose une décision de l’accueil. Préférer « Demande reçue, en attente de validation ». Le [gabarit](../app/views/gabarit.php) référence `style.css` et `index.php`, absents de la racine publique.
7. Le [fichier de connexion](../app/config/_connection_bd.php) existe mais le parcours ne le charge pas. Il configure le fuseau horaire et une connexion locale. Centraliser l’initialisation, utiliser `utf8mb4`, fournir les paramètres hors dépôt et journaliser les erreurs techniques côté serveur sans afficher le détail PDO au visiteur.

## 4. Fonctionnement cible par page

Les noms de routes ci-dessous sont des propositions. Seule `reservation.php` est actuellement présente. Les schémas de séquence [Réservation](uml/diagramme_sequence_reservation.puml) et [Accueil](uml/diagramme_sequence_accueil.puml) décrivent des comportements prévus. Les URL courtes de ces dessins ne disposent pas de routage vérifié.

### Accueil — personnel d’accueil, intranet

- **Lire** les demandes en attente avec date de jeu, créneau, scénario, référent, équipe et effectif. Afficher une liste vide explicite quand aucune demande ne reste.
- **Décider** depuis la fiche. Le serveur identifie l’agent connecté, vérifie son rôle et accepte uniquement une transition de `en_attente` vers `validee` ou `refusee` pour ce parcours.
- **Enregistrer** le statut et `id_agent_accueil` ensemble. Conditionner la mise à jour au statut initial. Si deux agents répondent, le second reçoit l’état courant sans écraser la première décision.
- **Transmettre** les demandes validées à la préparation. Une demande refusée ne doit pas produire de séance. Le diagramme d’accueil prévoit un changement de statut, mais aucun contrôleur, service de décision, accès SQL ou écran correspondant n’existe ici.

### Réservation — client référent, extranet

- Identifier le client connecté, préremplir ses coordonnées, sélectionner ou créer son équipe, saisir le nombre de participants, le scénario, la date et le créneau. Le formulaire actuel demande uniquement les coordonnées et le choix de jeu.
- Charger les scénarios et les créneaux disponibles depuis la base. Valider à nouveau les identifiants côté serveur. Associer l’équipe au client de la session et appliquer la règle d’une réservation active à la fois.
- Créer la demande en transaction, retourner sa référence et afficher son statut. Après succès, rediriger vers un récapitulatif pour éviter une resoumission au rafraîchissement.
- Définir la capacité par date, créneau et scénario. Si une seule équipe est admise, deux requêtes simultanées doivent aboutir à une seule occupation active. Si plusieurs mallettes permettent des séances parallèles, réserver une ressource disponible. Les annulations et refus doivent libérer la capacité suivant la règle retenue. Un simple contrôle préalable en PHP ne suffit pas.

### Préparation — agent de préparation, intranet

- Partir des réservations validées, afficher le scénario et la mallette associée ou à affecter. Identifier le préparateur depuis sa session. Le terme « technicien » doit être rapproché de la fonction « Agent de préparation » déjà utilisée pour l’import.
- Afficher les accessoires de la mallette, les quantités, les énigmes liées et les accessoires indépendants. Inclure la boîte cadenassable même si elle ne référence aucune énigme. Vérifier aussi que le matériel requis appartient à la bonne mallette.
- Enregistrer pour chaque ligne « conforme » ou « non conforme » et un commentaire éventuel. Recharger la page pour prouver la persistance. Contrôler que chaque ligne soumise appartient à la mallette autorisée.
- `Accessoire.operationnel` représente l’état courant. Sa valeur initiale à faux confond un objet non contrôlé et un objet en défaut. Une fiche de contrôle datée par séance, préparateur et accessoire permettrait de distinguer ces cas et de garder l’historique. Une ligne de quantité deux ne distingue pas deux exemplaires dont un seul fonctionne.
- Proposition à valider avec le groupe : empêcher la remise tant qu’un élément indispensable est absent, non contrôlé ou non conforme. Prévoir un nouveau contrôle après remplacement.

### Responsable d’équipe — animateur chargé de la séance, intranet

- Limiter la liste aux séances attribuées au responsable connecté. Afficher le scénario, la date, l’équipe, les énigmes, les fiches d’aide et l’inventaire avec le résultat de la préparation.
- Utiliser `Enigme.consigne` et `Enigme.solution` comme première source de copions si leur contenu suffit. Pour des fiches rédigées séparément, prévoir un contenu lié au scénario ou à l’énigme. Ne pas exposer les solutions sur l’extranet.
- **Hypothèse à confirmer** — le bouton atteste que le responsable a pris connaissance du dossier et reçu la mallette. Il pourrait s’intituler « Confirmer la prise en charge ». Conserver l’auteur, la séance et la date. Un second clic doit retrouver la même confirmation. Une prise en charge ne signifie pas que la séance est terminée.
- Aucun écran ni enregistrement de cette confirmation n’apparaît dans les sources examinées. Si le bouton doit plutôt lancer ou clôturer la séance, adapter son libellé et sa transition avant de développer.

## 5. Données et intégration entre les branches

Les références Git utilisées sont locales au moment de l’examen. Aucune fusion n’a été effectuée.

| Référence | Ce qu’elle apporte | Conséquence |
|---|---|---|
| `web/optimisation_adaptation` · `6df7590` | PHP, deux diagrammes UML et [ancien schéma](scripts/creer_base_escape_game.sql) avec `Reservations`, `Sceance`, `Animateur`, `Affectation` | Les noms et les relations divergent du schéma récent. |
| `origin/main` · `7841d67` | Schéma MariaDB sous `docs/scripts/db/`, imports et tables de rôles. Dans `app/`, seuls des fichiers de maintien des dossiers sont suivis. | Intégrer le code PHP et le SQL dans une même version testable. |
| `insert_db` · `b0de0e3` | Ajout de `Accessoire.id_enigme` facultatif et des affectations dans l’import | Référence proposée pour les quatre pages. Ce lien manque dans la révision de `origin/main` examinée. |
| `origin/serveur_linux` · `1b017e9` | Configuration SSO, notamment `docs/scripts/linux/05_sso.sh` | Présence de scripts uniquement. Déploiement et connexion effective non vérifiés. |

### Relations à utiliser dans le modèle récent

- **Accueil et réservation** — joindre `Reservation` à `Client`, `Equipe`, `Creneau`, `Scenario` et `Statut`. Le lien vers l’agent est facultatif avant décision. La clé composée équipe/client garantit la cohérence du référent. L’unicité actuelle de `Equipe.id_client` limite aussi le renouvellement des équipes dans le temps.
- **Planification** — une réservation donne lieu au plus à une séance. `Seance` impose responsable et mallette dès la création, et `Mallette` impose un préparateur. Il faut donc affecter les ressources avant la création de la séance ou distinguer une étape de planification. Proposition pour la première version : afficher les demandes validées sans séance au préparateur et finaliser la séance quand les affectations sont connues.
- **Contenu** — le scénario est obtenu par la réservation. Les énigmes et accessoires sont rattachés à la mallette. Il manque une règle de composition attendue par scénario pour détecter automatiquement un élément oublié. Une association facultative vers une énigme ne garantit pas que chaque énigme possède un accessoire.
- **Import** — prévoir des données de démonstration pour les clients, scénarios, créneaux, mallettes et affectations. Les imports employés et matériel ne constituent pas une séance prête à jouer. La procédure `reserver_creneau` attend des identifiants et un effectif. Elle crée une demande en attente. L’adaptation PHP doit gérer explicitement la concurrence et les erreurs métier.

## 6. Accès, fiabilité et décisions à prendre

L’extranet utilise le compte client. L’intranet s’appuie sur l’identité authentifiée fournie par Apache. La configuration Linux consultée conserve le domaine dans `REMOTE_USER` alors que `Employe.id_ad` contient le nom court. Vérifier le domaine attendu avant la correspondance. Le domaine AD confirmé est `derniere.minute.lan`. La correction locale de `serveur_linux` reste à vérifier sur le serveur déployé. Réserver les opérations métier aux employés reconnus et au rôle prévu, y compris lors d’un accès direct à une action.

Pour chaque écriture, prévoir une vérification de session, des droits sur la ressource, un jeton CSRF, des requêtes préparées et une gestion transactionnelle. Le serveur doit déterminer l’identité de l’auteur. Distinguer une liste vide, un conflit de réservation et une panne de base. Conserver les messages compréhensibles et les saisies valides.

**Décisions qui conditionnent le développement** — préciser la capacité simultanée, qui affecte le responsable et la mallette, comment traiter les exemplaires multiples et ce qu’atteste le bouton final. Aucune de ces décisions ne doit être déduite des seules données d’exemple.

## 7. Ordre de réalisation recommandé

1. Réunir le PHP et le schéma récent dans un environnement de test. Ajouter un scénario, un créneau, une équipe, une mallette et les comptes de démonstration nécessaires. Corriger la navigation et les formats d’heure.
2. Connecter le service à MariaDB, sécuriser la session client et créer une demande en attente visible par l’accueil. Tester deux demandes simultanées et une date passée.
3. Vérifier le SSO et les rôles côté serveur. Livrer la validation et le refus par l’accueil, puis l’affectation des ressources.
4. Enregistrer les contrôles du matériel. Tester le cas d’une non-conformité puis d’une correction.
5. Afficher les copions et la mallette au responsable affecté. Enregistrer une confirmation unique et vérifier sa persistance.

La [grille de recette](bilan_mvc.md#recette) précise ce qu’il faut observer pour accepter ces livraisons.
