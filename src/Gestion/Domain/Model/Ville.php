<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Exception\DomainException;

class Ville
{
    private ?int $id = null;

    public function __construct(private int $paysId, private string $nom)
    {
        $this->normaliser();
    }

    public function modifier(int $paysId, string $nom): void
    {
        $this->paysId = $paysId;
        $this->nom = $nom;
        $this->normaliser();
    }

    private function normaliser(): void
    {
        $this->nom = trim($this->nom);
        if ($this->nom === '') {
            throw new DomainException('Le nom de la ville est obligatoire.', 'validation');
        }
    }

    public function id(): ?int { return $this->id; }
    public function paysId(): int { return $this->paysId; }
    public function nom(): string { return $this->nom; }
}
