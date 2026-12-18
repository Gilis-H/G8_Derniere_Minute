<?php
declare(strict_types=1);

final class PreparationValidator
{
    public static function id(mixed $valeur): int
    {
        if (!is_string($valeur) || !ctype_digit($valeur) || (int)$valeur < 1
            || (string)(int)$valeur !== $valeur) {
            throw new DomainException('Sélection incorrecte.');
        }
        return (int)$valeur;
    }

    public static function liste(mixed $valeurs): array
    {
        if (!is_array($valeurs)) {
            throw new DomainException('Liste incorrecte.');
        }
        return array_unique(array_map([self::class, 'id'], array_values($valeurs)));
    }

    public static function planning(mixed $lignes): array
    {
        if (!is_array($lignes) || !$lignes) {
            throw new DomainException('Planning manquant.');
        }
        $changements = [];
        foreach ($lignes as $cle => $ligne) {
            $id = self::id((string)$cle);
            $ancienne = ($ligne['ancienne'] ?? null) === '0' ? 0 : self::id($ligne['ancienne'] ?? null);
            $nouvelle = ($ligne['nouvelle'] ?? null) === '0' ? null : self::id($ligne['nouvelle'] ?? null);
            if ($ancienne !== (int)$nouvelle) {
                $changements[$id] = compact('ancienne', 'nouvelle');
            }
        }
        return $changements;
    }
}
