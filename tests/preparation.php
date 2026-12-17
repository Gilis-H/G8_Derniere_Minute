<?php
declare(strict_types=1);
require __DIR__.'/../app/controllers/PreparationController.php';
require __DIR__.'/../app/models/PreparationDemo.php';

function verifier(bool $ok, string $test): void
{
    if (!$ok) {
        throw new RuntimeException($test);
    }
    echo "OK $test\n";
}

function refuser(callable $action, string $test): void
{
    try {
        $action();
    } catch (DomainException $e) {
        verifier(true, $test);
        return;
    }
    throw new RuntimeException($test);
}

$_SESSION = [];
$bd = PreparationDemo::ouvrir();
$service = new PreparationService(new PreparationModele($bd, 'demo'));
$controleur = new PreparationController($service);
refuser(fn() => new PreparationModele($bd, 'animation'), 'Rôle incorrect');
refuser(fn() => $controleur->traiter('POST', [], [], 'secret'), 'Jeton absent');
$stock = $service->consulter();
verifier(count($stock['seances']) === 3 && count($stock['articles']) === 6 && count($stock['enigmes']) === 4, 'Inventaire');
refuser(fn() => $service->creer(2, [], [3]), 'Création sans énigme');
refuser(fn() => $service->creer(2, [1], []), 'Énigme déjà affectée');
refuser(fn() => $service->creer(2, [3], []), 'Matériel en défaut');
verifier(isset($stock['seances'][2]['options'][1]), 'Mallette disponible pour un autre thème');
verifier(count($service->consulter()['mallettes']) === 1, 'Aucun brouillon');
$id = $service->creer(2, [2], [3]);
verifier(count($service->consulter()['mallettes'][$id]->accessoires) === 2, 'Matériel requis et indépendant');
refuser(fn() => $service->creer(2, [4], [3]), 'Accessoire réservé');
$service->confirmer([2 => ['nouvelle' => $id, 'ancienne' => 0]]);
$service->confirmer([1 => ['nouvelle' => 1, 'ancienne' => 0]]);
$service->confirmer([3 => ['nouvelle' => 1, 'ancienne' => 0]]);
function planning(PreparationController $controleur, array $paires): void
{
    $planning = [];
    foreach ($paires as $id => [$avant, $apres]) {
        $planning[$id] = ['ancienne' => (string)$avant, 'nouvelle' => (string)$apres];
    }
    $controleur->traiter('POST', [], ['jeton' => 'ok', 'action' => 'confirmer', 'planning' => $planning], 'ok');
}
$liste = $service->consulter()['seances'];
verifier(!isset($liste[2]['options'][1]) && isset($liste[3]['options'][1]), 'Exclusion limitée au créneau');
planning($controleur, [1 => [1, 0]]);
verifier(isset($service->consulter()['seances'][2]['options'][1]), 'Retrait libère la mallette');
planning($controleur, [1 => [0, $id], 2 => [$id, 1]]);
$liste = $service->consulter()['seances'];
verifier($liste[1]['id_mallette'] == $id && $liste[2]['id_mallette'] == 1, 'Deux changements simultanés');
refuser(fn() => planning($controleur, [1 => [$id, 1], 3 => [1, 0]]), 'Double affectation interdite');
verifier($service->consulter()['seances'][3]['id_mallette'] == 1, 'Aucune écriture partielle');
refuser(fn() => planning($controleur, [2 => [$id, 0]]), 'Planning périmé');
planning($controleur, [1 => [$id, 1], 2 => [1, $id]]);
verifier($service->consulter()['seances'][1]['id_mallette'] == 1, 'Permutation directe');
$bd->exec("UPDATE Creneau SET heure_debut='14:30:00' WHERE id_creneau=2");
refuser(fn() => planning($controleur, [3 => [1, $id]]), 'Chevauchement partiel');
$bd->exec("UPDATE Creneau SET heure_debut='15:00:00' WHERE id_creneau=2");
verifier(isset($service->consulter()['seances'][3]['options'][$id]), 'Créneaux consécutifs autorisés');
$bd->exec('UPDATE Reservation SET id_creneau=1 WHERE id_reservation=3');
refuser(fn() => $service->confirmer([3 => ['nouvelle' => 1, 'ancienne' => 1]]), 'Chevauchement');
$service->controler(4, false);
refuser(fn() => $service->confirmer([2 => ['nouvelle' => $id, 'ancienne' => $id]]), 'Mallette invalide');
PreparationDemo::conserver($bd);
$bd = PreparationDemo::ouvrir();
$r = (new PreparationModele($bd, 'animation', true))->inventaire();
verifier((int)$r['seances'][2]['id_mallette'] === $id && !$r['mallettes'][$id]->valide(), 'Défaut visible après rechargement');
$service = new PreparationService(new PreparationModele($bd, 'demo'));
$remplacement = $service->creer(2, [4], []);
$service->confirmer([2 => ['nouvelle' => $remplacement, 'ancienne' => $id]]);
verifier((int)$service->consulter()['seances'][2]['id_mallette'] === $remplacement, 'Remplacement confirmé');

refuser(fn() => $service->supprimer($remplacement), 'Suppression refusée si une séance utilise la mallette');
$controleur = new PreparationController($service);
$post = ['jeton' => 'test', 'action' => 'supprimer', 'mallette' => (string)$id];
refuser(fn() => $controleur->traiter('POST', [], $post, 'test'), 'Confirmation explicite obligatoire');
$stock = $service->consulter();
$boites = array_filter($stock['articles'], fn($a) => $a->nom === 'Boîte cadenassable');
verifier(count($boites) === 2 && count(array_filter($boites, fn($a) => $a->disponible())) === 1,
    'Une boîte affectée, une autre libre');
$controleur->traiter('POST', [], $post + ['accord' => 'oui'], 'test');
$stock = $service->consulter();
verifier(!isset($stock['mallettes'][$id]) && $stock['enigmes'][2]['id_mallette'] === null
    && $stock['articles'][3]->disponible() && $stock['articles'][4]->mallette === null
    && !$stock['articles'][4]->operationnel, 'Restitution sans effacer les défauts');
verifier((int)$bd->query('SELECT SUM(quantite) FROM Accessoire')->fetchColumn() === 8, 'Stock total conservé');

// Le message invisible requiert la lampe ET le stylo, même si la lampe suffit à créer un lien.
$bd->exec('UPDATE Accessoire SET id_mallette=NULL WHERE id_accessoire=2');
verifier(!$service->consulter()['mallettes'][1]->valide(), 'Une partie du matériel requis manque');
refuser(fn() => $service->confirmer([1 => ['nouvelle' => 1, 'ancienne' => 0]]), 'Confirmation refusée si mallette incomplète');
$bd->exec('UPDATE Accessoire SET id_enigme=NULL WHERE id_accessoire=1');
verifier(!$service->consulter()['mallettes'][1]->valide(), 'Accessoire sans lien avec l’énigme');
$service->controler(4, true);
$autre = $service->creer(2, [2], []);
$service->confirmer([2 => ['nouvelle' => $autre, 'ancienne' => $remplacement]]);
$service->supprimer($remplacement);
$service->controler(6, false);
verifier(isset($service->consulter()['kits'][4]), 'Un autre cadenas conforme reste disponible');
$nouvelle = $service->creer(2, [4], []);
verifier($service->consulter()['mallettes'][$nouvelle]->valide(), 'Un seul exemplaire conforme est requis par type');
