<?php
declare(strict_types=1);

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
