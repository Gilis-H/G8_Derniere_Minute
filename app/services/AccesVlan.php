<?php
declare(strict_types=1);

final class AccesVlan
{
    private const RESEAUX_PAR_PAGE = [
        'accueil.php' => '192.168.20.0/27',
        'responsable.php' => '192.168.30.0/27',
        'preparation.php' => '192.168.40.0/27',
    ];

    public static function estAutorise(string $page, string $adresse): bool
    {
        $reseau = self::RESEAUX_PAR_PAGE[$page] ?? null;
        return $reseau !== null && self::appartientAuReseauIpv4($adresse, $reseau);
    }

    public static function exiger(string $page): void
    {
        $adresse = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!is_string($adresse) || !self::estAutorise($page, $adresse)) {
            http_response_code(403);
            exit('Accès refusé.');
        }
    }

    private static function appartientAuReseauIpv4(string $adresse, string $reseau): bool
    {
        $parties = explode('/', $reseau, 2);
        if (count($parties) !== 2 || !ctype_digit($parties[1])) {
            return false;
        }

        $adresseBinaire = inet_pton($adresse);
        $reseauBinaire = inet_pton($parties[0]);
        $prefixe = (int) $parties[1];
        if (
            $adresseBinaire === false
            || $reseauBinaire === false
            || strlen($adresseBinaire) !== 4
            || strlen($reseauBinaire) !== 4
            || $prefixe < 0
            || $prefixe > 32
        ) {
            return false;
        }

        $octetsFixes = intdiv($prefixe, 8);
        if (substr($adresseBinaire, 0, $octetsFixes) !== substr($reseauBinaire, 0, $octetsFixes)) {
            return false;
        }

        $bitsRestants = $prefixe % 8;
        if ($bitsRestants === 0) {
            return true;
        }

        $masque = (0xff << (8 - $bitsRestants)) & 0xff;
        return (ord($adresseBinaire[$octetsFixes]) & $masque)
            === (ord($reseauBinaire[$octetsFixes]) & $masque);
    }
}
