<?php
declare(strict_types=1);

require_once __DIR__ . '/Accessoire.php';

final readonly class Mallette
{
    /** @param Accessoire[] $accessoires */
    public function __construct(
        public int $id,
        public int $scenario,
        public array $enigmes,
        public array $accessoires,
        private array $requis = []
    ) {}

    // La conformité est recalculée à chaque consultation, même après affectation.
    public function valide(): bool
    {
        if (!$this->enigmes || !$this->accessoires) {
            return false;
        }
        $couvertes = [];
        foreach ($this->accessoires as $a) {
            if (!$a->operationnel || $a->quantite < 1) {
                return false;
            }
            if ($a->enigme !== null) {
                $couvertes[$a->enigme][$a->nom] = true;
            }
        }
        foreach ($this->enigmes as $id => $enigme) {
            if (empty($couvertes[$id]) || array_diff_key($this->requis[$id] ?? [], $couvertes[$id])) {
                return false;
            }
        }
        return !array_diff_key($couvertes, $this->enigmes);
    }
}
