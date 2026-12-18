<?php
declare(strict_types=1);

require __DIR__ . '/../app/services/AccesVlan.php';

$cas = [
    ['Accueil autorisé depuis VLAN 20', 'accueil.php', '192.168.20.14', true],
    ['Accueil refusé depuis VLAN 30', 'accueil.php', '192.168.30.14', false],
    ['Accueil refusé hors du sous-réseau VLAN 20', 'accueil.php', '192.168.20.32', false],
    ['Responsable autorisé depuis VLAN 30', 'responsable.php', '192.168.30.14', true],
    ['Responsable refusé depuis VLAN 20', 'responsable.php', '192.168.20.14', false],
    ['Préparation autorisée depuis VLAN 40', 'preparation.php', '192.168.40.14', true],
    ['Préparation refusée depuis VLAN 30', 'preparation.php', '192.168.30.14', false],
    ['Adresse IPv6 refusée', 'accueil.php', '2001:db8::1', false],
    ['Adresse invalide refusée', 'accueil.php', 'adresse-invalide', false],
    ['Page inconnue refusée', 'autre.php', '192.168.20.14', false],
];

foreach ($cas as [$nom, $page, $adresse, $attendu]) {
    if (AccesVlan::estAutorise($page, $adresse) !== $attendu) {
        throw new RuntimeException($nom);
    }
    echo "OK $nom\n";
}
