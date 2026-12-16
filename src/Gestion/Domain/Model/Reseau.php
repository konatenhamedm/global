<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Exception\DomainException;

/** Réseau commercial de panneaux (ex. Grands formats Abidjan, 4x3 intérieur, aéroports…), créé et paramétré par l'administrateur. */
class Reseau
{
    private ?int $id = null;

    public function __construct(
        private string $code,
        private string $libelle,
        private ?string $description = null,
        private ?int $paysId = null,
        private int $ordre = 0,
        private bool $actif = true,
    ) {
        $this->normaliser();
    }

    public function modifier(string $code, string $libelle, ?string $description, ?int $paysId, int $ordre, bool $actif): void
    {
        $this->code = $code;
        $this->libelle = $libelle;
        $this->description = $description;
        $this->paysId = $paysId;
        $this->ordre = $ordre;
        $this->actif = $actif;
        $this->normaliser();
    }

    private function normaliser(): void
    {
        $this->code = strtoupper(preg_replace('/[^A-Za-z0-9_]+/', '_', trim($this->code)) ?? '');
        $this->code = trim($this->code, '_');
        $this->libelle = trim($this->libelle);
        if ($this->code === '' || strlen($this->code) > 40) {
            throw new DomainException('Le code du réseau est obligatoire (40 caractères maximum, lettres, chiffres et _).', 'validation');
        }
        if ($this->libelle === '') {
            throw new DomainException('Le libellé du réseau est obligatoire.', 'validation');
        }
    }

    public function id(): ?int { return $this->id; }
    public function code(): string { return $this->code; }
    public function libelle(): string { return $this->libelle; }
    public function description(): ?string { return $this->description; }
    public function paysId(): ?int { return $this->paysId; }
    public function ordre(): int { return $this->ordre; }
    public function actif(): bool { return $this->actif; }
}
