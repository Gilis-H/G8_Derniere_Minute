# Comprendre planning.js ligne par ligne

[Script original](../app/public/js/planning.js) · [Vue qui fournit le HTML](../app/views/VuePreparation.php) · [Contrôles du serveur](../app/services/preparation_service.php)

**Sur quelle page intervient ce fichier ?** Sur le planning de Préparation. Accueil utilise des formulaires PHP pour changer les statuts. Ses menus ne sont pas gérés par ce script.

## Essai à reproduire

Supposons que la mallette nº 1 soit valide et que les trois séances du même jour commencent sans mallette.

| Action | Séance A, 14 h | Séance B, 14 h | Séance C, 15 h | Compteur |
|---|---|---|---|---|
| Ouvrir la page | Disponible | Disponible | Disponible | 0 |
| Choisir la nº 1 pour A | Sélectionnée | Retirée du menu | Disponible | 1 |
| Remettre A sur « Sans mallette » | Disponible | Disponible | Disponible | 0 |
| Choisir la nº 1 pour B et C | Retirée du menu | Sélectionnée | Sélectionnée | 2 |

Le cas limite se joue ligne 18. Entre 14 h et 14 h 30, l’écart vaut 1 800 secondes, inférieur à 3 600. Entre 14 h et 15 h, il vaut exactement 3 600. La première séance se termine au moment où la suivante commence.

## Lecture du fichier

Les numéros correspondent au fichier source. Les lignes vides 6, 20 et 43 séparent les blocs. Le DOM est la représentation de la page HTML que JavaScript peut lire et modifier dans le navigateur.

### Retrouver les éléments de la page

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

### Mémoriser les choix avant de modifier les menus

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

### Identifier les mallettes occupées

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

### Reconstruire les options de chaque séance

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

### Signaler les changements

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

### Déclencher le calcul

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

## À retenir pour la défense orale

**Que se passe-t-il quand je confirme ?** Le navigateur envoie le formulaire en POST avec l’ancienne et la nouvelle valeur de chaque séance. Le [contrôleur](../app/controllers/PreparationController.php) vérifie le jeton et le [validateur](../app/models/PreparationValidator.php) isole les changements. Le service vérifie le planning final avant que le [modèle](../app/models/PreparationModele.php) écrive dans MariaDB.

**Deux préparateurs voient-ils les changements de l’autre en direct ?** Non. Le script recalcule les choix de sa propre page. Il faut recharger le planning pour récupérer les affectations enregistrées ailleurs. Ce rechargement abandonne les choix provisoires.

**Pourquoi refaire les contrôles côté serveur ?** Un autre préparateur a pu confirmer entre-temps. Le serveur relit les données sous verrou et peut refuser toute la modification si la mallette est occupée ou défectueuse.
