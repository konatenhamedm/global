<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Enum\ModePaiement;

/** Un encaissement sur un contrat : montant TTC, date, mode et référence de la pièce (n° de virement, de chèque…). */
class PaiementContrat
{
    private ?int $id = null;
    private ?ContratLocation $contrat = null;
    private \DateTimeImmutable $createdAt;

    public function __construct(
        private int $montant,
        private \DateTimeImmutable $datePaiement,
        private ModePaiement $mode,
        private ?string $reference,
        private ?string $note,
        private ?string $enregistrePar,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function attacherA(ContratLocation $c): void { $this->contrat = $c; }

    public function id(): ?int { return $this->id; }
    public function montant(): int { return $this->montant; }
    public function datePaiement(): \DateTimeImmutable { return $this->datePaiement; }
    public function mode(): ModePaiement { return $this->mode; }
    public function reference(): ?string { return $this->reference; }
    public function note(): ?string { return $this->note; }
    public function enregistrePar(): ?string { return $this->enregistrePar; }
    public function createdAt(): \DateTimeImmutable { return $this->createdAt; }
    public function contrat(): ?ContratLocation { return $this->contrat; }
}
