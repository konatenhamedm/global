<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Enum\StatutProposition;
use App\Gestion\Domain\Exception\DomainException;

/** Proposition commerciale envoyée à un client (prévisions de ventes, cahier des charges §2.4). */
class PropositionCommerciale
{
    private ?int $id = null;
    private StatutProposition $statut = StatutProposition::EN_ATTENTE;
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $deciseLe = null;

    public function __construct(
        private string $reference,
        private int $clientId,
        private string $clientNom,
        private string $objet,
        private int $montantEstimeHt,
        private int $probabilite,
        private \DateTimeImmutable $envoyeLe,
        private ?string $commercialNom = null,
        private ?string $commentaire = null,
    ) {
        if ($montantEstimeHt < 0) {
            throw new DomainException('Le montant estimé ne peut pas être négatif.', 'montant_negatif');
        }
        if ($probabilite < 0 || $probabilite > 100) {
            throw new DomainException('La probabilité doit être comprise entre 0 et 100 %.', 'probabilite_invalide');
        }
        $this->createdAt = new \DateTimeImmutable();
    }

    public function accepter(): void { $this->decider(StatutProposition::ACCEPTEE); $this->probabilite = 100; }
    public function refuser(): void { $this->decider(StatutProposition::REFUSEE); $this->probabilite = 0; }

    private function decider(StatutProposition $s): void
    {
        if ($this->statut !== StatutProposition::EN_ATTENTE) {
            throw new DomainException('Cette proposition a déjà été traitée.', 'transition_invalide');
        }
        $this->statut = $s;
        $this->deciseLe = new \DateTimeImmutable();
    }

    /** Vente potentielle pondérée par la probabilité de closing (proposition en attente uniquement). */
    public function ventePotentielle(): int
    {
        return $this->statut === StatutProposition::EN_ATTENTE ? (int) round($this->montantEstimeHt * $this->probabilite / 100) : 0;
    }

    public function id(): ?int { return $this->id; }
    public function reference(): string { return $this->reference; }
    public function clientId(): int { return $this->clientId; }
    public function clientNom(): string { return $this->clientNom; }
    public function objet(): string { return $this->objet; }
    public function montantEstimeHt(): int { return $this->montantEstimeHt; }
    public function probabilite(): int { return $this->probabilite; }
    public function envoyeLe(): \DateTimeImmutable { return $this->envoyeLe; }
    public function commercialNom(): ?string { return $this->commercialNom; }
    public function commentaire(): ?string { return $this->commentaire; }
    public function statut(): StatutProposition { return $this->statut; }
    public function createdAt(): \DateTimeImmutable { return $this->createdAt; }
    public function deciseLe(): ?\DateTimeImmutable { return $this->deciseLe; }
}
