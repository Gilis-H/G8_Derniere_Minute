# Premiers pas en MVC avec la page Préparation

## 1. Que se passe-t-il quand tu ouvres une page PHP ?

Imagine que tu ouvres `preparation.php?id_mallette=1`. Le navigateur demande au serveur la page de la mallette 1. PHP s’exécute sur le serveur, qui renvoie du HTML. Le navigateur affiche ce HTML. Il ne se connecte jamais directement à MariaDB.

**MVC** signifie Modèle, Vue, Contrôleur. Les trois rôles répondent à trois questions.

| Question | Rôle | Exemple |
|---|---|---|
| Que demande l’utilisateur ? | Contrôleur | Lire la demande de consultation de la mallette 1 |
| Quelles données utiliser et quelles règles respecter ? | Modèle | Retrouver les accessoires de cette mallette |
| Comment présenter le résultat ? | Vue | Afficher un tableau avec une ligne par accessoire |

Dans ce projet, on répartit aussi le travail entre un validateur, qui vérifie la forme des données, et un service, qui applique les règles métier. Par exemple, vérifier que 1 est un entier positif relève de la validation. Vérifier que la mallette 1 est affectée au préparateur connecté relève du service.

## 2. Suivre la page existante dans l’éditeur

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

## 3. Premier exercice pour la préparation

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

## 4. Comment transformer l’exercice en vraie page

1. **Lecture avec données fictives.** Dans le découpage final, la liste vient du contrôleur. La vue ne garde que le rendu. Le point d’entrée transmet la liste et charge le gabarit comme pour la réservation.
2. **Lecture en base.** Le modèle reçoit une connexion PDO et recherche les accessoires de la mallette demandée. Utiliser le schéma récent de `insert_db`. Une jointure externe gauche (`LEFT JOIN`) conserve les objets sans énigme. C’est le cas de la boîte. Le résultat doit fournir les mêmes clés que le tableau de l’exercice.
3. **Contrôle d’accès.** Pour les vraies données, identifier le préparateur côté serveur et contrôler son affectation à chaque requête. Changer le numéro dans l’URL ne doit jamais donner accès à une autre mallette.
4. **Écriture.** Le formulaire envoie en POST les choix par identifiant d’accessoire. Le serveur vérifie les droits, le jeton du formulaire, les identifiants et les choix, puis enregistre les contrôles ensemble. Après rechargement, les valeurs doivent être conservées. Décider comment distinguer un matériel non contrôlé d’un défaut avant de coder cette étape.

Pour aujourd’hui, savoir expliquer le passage de la liste à la vue et le cas de la liste vide est un bon premier objectif. Pour la suite, consulte le [bilan](bilan_mvc.md) et le [rapport complet](rapport_mvc.md).