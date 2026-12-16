<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\ValueObject\Periode;

/** Un panneau loué dans un contrat. Les montants taxes sont mensuels et facturés en sus si `taxesEnSus`. */
class ContratLigne
{
    private ?int $id = null;
    private ?ContratLocation $contrat = null;
    private \DateTimeImmutable $dateDebut;
    private \DateTimeImmutable $dateFin;

    public function __construct(
        private int $panneauId,
        private string $reference,
        private ?string $emplacement,
        private ?string $format,
        private ?string $eclairage,
        \DateTimeInterface $dateDebut,
        \DateTimeInterface $dateFin,
        private int $loyerMensuelHt,
        private int $taxeOdpMensuelle = 0,
        private int $taxeTmMensuelle = 0,
        private bool $taxesEnSus = false,
    ) {
        $p = new Periode($dateDebut, $dateFin);
        $this->dateDebut = $p->debut;
        $this->dateFin = $p->fin;
        if ($loyerMensuelHt < 0 || $taxeOdpMensuelle < 0 || $taxeTmMensuelle < 0) {
            throw new DomainException('Les montants ne peuvent pas être négatifs.', 'montant_negatif');
        }
    }

    public function attacherA(ContratLocation $c): void { $this->contrat = $c; }
    public function periode(): Periode { return new Periode($this->dateDebut, $this->dateFin); }
    public function montantLocationHt(): int { return (int) round($this->loyerMensuelHt * $this->periode()->nombreDeMois()); }
    public function montantTaxesEnSus(): int
    {
        return $this->taxesEnSus ? (int) round(($this->taxeOdpMensuelle + $this->taxeTmMensuelle) * $this->periode()->nombreDeMois()) : 0;
    }

    public function id(): ?int { return $this->id; }
    public function panneauId(): int { return $this->panneauId; }
    public function reference(): string { return $this->reference; }
    public function emplacement(): ?string { return $this->emplacement; }
    public function format(): ?string { return $this->format; }
    public function eclairage(): ?string { return $this->eclairage; }
    public function dateDebut(): \DateTimeImmutable { return $this->dateDebut; }
    public function dateFin(): \DateTimeImmutable { return $this->dateFin; }
    public function loyerMensuelHt(): int { return $this->loyerMensuelHt; }
    public function taxeOdpMensuelle(): int { return $this->taxeOdpMensuelle; }
    public function taxeTmMensuelle(): int { return $this->taxeTmMensuelle; }
    public function taxesEnSus(): bool { return $this->taxesEnSus; }
}
