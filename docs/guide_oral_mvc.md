# Dernière Minute · Guide de défense du site web

**Fil conducteur** — Comment une lampe UV passe-t-elle de l’inventaire du préparateur à la fiche du responsable d’équipe ?

1. [Repérer le MVC](#1-repérer-le-mvc)
2. [Lire les classes PHP](#2-lire-les-classes-php)
3. [Suivre une affectation](#3-suivre-une-affectation)
4. [Expliquer les requêtes SQL](#4-expliquer-les-requêtes-sql)
5. [Préparer la démonstration](#5-préparer-la-démonstration)

## 1. Repérer le MVC

| Partie | Question à laquelle elle répond | Exemple du projet |
|---|---|---|
| Modèle | Quelles données lire ou enregistrer ? | [PreparationModele](../app/models/PreparationModele.php) interroge la base avec PDO et construit les objets. |
| Vue | Que voit l’utilisateur ? | [VuePreparation](../app/views/VuePreparation.php) produit les formulaires. [VueResponsable](../app/views/VueResponsable.php) affiche les séances et les fiches d’aide. |
| Contrôleur | Quelle action la requête demande-t-elle ? | [PreparationController](../app/controllers/PreparationController.php) distingue consultation, création, contrôle, suppression et confirmation. |

Le [service](../app/services/preparation_service.php) regroupe les règles métier qui impliquent plusieurs objets, comme le contrôle des horaires. Le [validateur](../app/models/PreparationValidator.php) vérifie la forme des données reçues. Le [gabarit](../app/views/gabarit.php) fournit le cadre HTML commun.

### Les parcours réellement implémentés

- [Réservation](../app/public/reservation.php) appelle son propre contrôleur, puis transmet le résultat à la vue du formulaire.
- [Préparation](../app/public/preparation.php) crée le modèle, le service et le contrôleur. Le contrôleur renvoie les données de la page ou une instruction de redirection.
- [Responsable](../app/public/responsable.php) appelle directement le modèle en lecture seule. Le point d’entrée assure ici le travail d’un petit contrôleur.
- **Accueil du personnel** fait partie des quatre interfaces prévues. Aucun point d’entrée dédié n’apparaît actuellement dans `app/public`.

**Question du jury — Pourquoi deux vues pour les mêmes données ?** Le préparateur doit pouvoir changer les affectations. Le responsable doit retrouver rapidement son équipe et les solutions. Les deux utilisent la même définition d’une mallette valide.

## 2. Lire les classes PHP

### De la classe à l’objet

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

### Encapsulation et relations entre objets

[Mallette](../app/models/entities/Mallette.php) contient des objets Accessoire. Sa méthode publique `valide()` consulte une propriété privée `$requis`. La vue peut demander le résultat sans reproduire le calcul.

- `public` autorise l’accès extérieur. `private` réserve l’accès à la classe qui déclare le membre. `protected` étend cet accès à la hiérarchie d’héritage.
- Une mallette **contient** des accessoires. L’héritage exprimerait « est un type de ». Le lien entre ces deux classes est donc une association.
- Repères théoriques pour le jury — `abstract` interdit l’instanciation directe d’une classe. Une `interface` décrit un contrat qu’une classe accepte avec `implements`. Ces mécanismes ne sont pas utilisés entre Mallette et Accessoire.

**Question du jury — Une lampe indisponible peut-elle faire partie d’une mallette valide ?** Oui. Dès qu’elle est affectée, elle est indisponible pour une autre mallette. Elle reste utilisable dans la sienne tant qu’elle fonctionne et que sa quantité est positive.

### Injection de dépendances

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

## 3. Suivre une affectation

### Avant la confirmation

Le [script du planning](../app/public/js/planning.js) recalcule les choix disponibles dès qu’un sélecteur change. Si la mallette 1 est choisie à 14 h, elle disparaît des autres séances simultanées. Choisir « Sans mallette » la libère dans les autres listes. Ces changements restent locaux jusqu’à la confirmation.

Le service fixe la durée à `public const DUREE_SECONDES = 3600;`. Dans la classe, `self::DUREE_SECONDES` lit cette constante. Deux débuts espacés de 59 minutes sont incompatibles pour une même mallette. À 60 minutes, la réutilisation est permise. Le thème de création reste indicatif.

### À la réception du formulaire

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

### Du côté du responsable

La vue affiche « En attente de préparation » sans mallette. Si un accessoire est défectueux, l’affectation reste enregistrée et une alerte remplace le contenu. Lorsque la mallette est valide, la vue affiche les quantités et les fiches d’aide dépliables avec consigne et solution.

```php
<?php foreach ($m->accessoires as $a): ?>
    <p><?= texte($a->nom) ?> × <?= $a->quantite ?></p>
<?php endforeach ?>
```

`foreach` parcourt un objet à la fois. `<?=` affiche une valeur. La fonction [texte()](../app/config/preparation.php) utilise `htmlspecialchars()` pour afficher les caractères spéciaux comme du texte HTML. Le nom stocké reste inchangé.

## 4. Expliquer les requêtes SQL

### Identifier l’employé avec PDO

```php
$role = $responsable ? 'Responsable' : 'Preparateur';
$q = $bd->prepare("SELECT id_employe FROM Employe JOIN $role USING(id_employe) WHERE id_ad = ?");
$q->execute([$login]);
$this->employe = (int)$q->fetchColumn();
```

PDO est l’interface PHP utilisée pour communiquer avec la base. L’opérateur ternaire choisit entre deux noms de tables fixes. `USING` relie les colonnes de même nom. `prepare()` réserve une place pour le login, `execute()` fournit sa valeur et `fetchColumn()` lit la première colonne. Sans correspondance, le modèle refuse l’accès.

**Pourquoi ne pas utiliser un second `?` pour la table ?** Un paramètre SQL représente une valeur. Le nom de table doit provenir d’un choix maîtrisé par le code.

### Retrouver les équipes du planning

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

### Enregistrer sans laisser un planning partiel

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

## 5. Préparer la démonstration

Sur une base de test, suivre le [guide de préparation](preparation.md). Pour XAMPP, le [lanceur local](scripts/local/lancer.ps1) associe chaque compte au premier employé de son rôle par identifiant. Les écritures touchent la base configurée.

1. Ouvrir Préparation avec `atelier` et Responsable avec `responsable` dans une fenêtre privée. Choisir une séance affectée à ce responsable. Les [séances de test](scripts/db/insert_seances_test.sql) sont réparties entre deux responsables.
2. Contrôler le matériel. Une énigme doit disposer d’au moins un accessoire et d’un exemplaire conforme de chaque matériel requis, identifié par son nom. Pour le message invisible, montrer le cas de la lampe UV et du stylo.
3. Créer une mallette, la choisir à 14 h et observer l’autre sélecteur de 14 h. Confirmer puis recharger la page Responsable.
4. Signaler un défaut sur un accessoire de cette mallette. Recharger la fiche et montrer l’alerte. Rétablir l’état initial du matériel de test.

**Limites à annoncer** — Le responsable consulte les données après rechargement. L’affectation est confirmée par le préparateur. Le bouton de confirmation propre au responsable reste à développer. Le test local vérifie les comptes Apache, pas l’authentification Kerberos du domaine.

Pour rejouer les contrôles automatisés depuis la racine du dépôt sous Windows, exécuter la commande suivante.

```powershell
C:\xampp\php\php.exe tests\preparation.php
```
