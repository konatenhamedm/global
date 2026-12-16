<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Exception\DomainException;

/** Pays d'implantation des réseaux (code ISO à 2 lettres). */
class Pays
{
    private ?int $id = null;

    public function __construct(private string $code, private string $nom)
    {
        $this->normaliser();
    }

    public function modifier(string $code, string $nom): void
    {
        $this->code = $code;
        $this->nom = $nom;
        $this->normaliser();
    }

    private function normaliser(): void
    {
        $this->code = strtoupper(trim($this->code));
        $this->nom = trim($this->nom);
        if (!preg_match('/^[A-Z]{2}$/', $this->code)) {
            throw new DomainException('Le code pays doit comporter 2 lettres (ex. CI).', 'validation');
        }
        if ($this->nom === '') {
            throw new DomainException('Le nom du pays est obligatoire.', 'validation');
        }
    }

    public function id(): ?int { return $this->id; }
    public function code(): string { return $this->code; }
    public function nom(): string { return $this->nom; }
}
