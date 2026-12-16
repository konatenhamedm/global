<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Service\CalculateurRentabilite;

/**
 * Données de gestion d'un panneau (le panneau lui-même reste dans le catalogue du site public) :
 * réseau commercial (code) et structure de coûts mensuels servant au calcul de rentabilité.
 */
class FichePanneau
{
    private ?int $id = null;
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        private int $panneauId,
        private string $reference,
        private string $reseau,
        private int $loyerLandlordMensuel = 0,
        private int $taxeOdpMensuelle = 0,
        private float $taxeMunicipaleParM2 = 0.0,
        private float $surfaceM2 = 0.0,
        private int $electriciteMensuelle = 0,
        private int $taxeFonciereMensuelle = 0,
        private int $tarifMensuelHt = 0,
    ) {
        $this->updatedAt = new \DateTimeImmutable();
        $this->assertCouts();
    }

    public function mettreAJour(string $reseau, int $loyerLandlord, int $taxeOdp, float $taxeMunicipaleParM2, float $surfaceM2, int $electricite, int $taxeFonciere, int $tarifMensuelHt): void
    {
        $this->reseau = $reseau;
        $this->loyerLandlordMensuel = $loyerLandlord;
        $this->taxeOdpMensuelle = $taxeOdp;
        $this->taxeMunicipaleParM2 = $taxeMunicipaleParM2;
        $this->surfaceM2 = $surfaceM2;
        $this->electriciteMensuelle = $electricite;
        $this->taxeFonciereMensuelle = $taxeFonciere;
        $this->tarifMensuelHt = $tarifMensuelHt;
        $this->updatedAt = new \DateTimeImmutable();
        $this->assertCouts();
    }

    private function assertCouts(): void
    {
        foreach ([$this->loyerLandlordMensuel, $this->taxeOdpMensuelle, $this->electriciteMensuelle, $this->taxeFonciereMensuelle, $this->tarifMensuelHt] as $v) {
            if ($v < 0) {
                throw new DomainException('Les montants ne peuvent pas être négatifs.', 'montant_negatif');
            }
        }
        if ($this->taxeMunicipaleParM2 < 0 || $this->surfaceM2 < 0) {
            throw new DomainException('La surface et le tarif de taxe municipale doivent être positifs.', 'montant_negatif');
        }
    }

    /** @return array{loyerLandlord:int, taxeOdp:int, taxeMunicipale:int, electricite:int, taxeFonciere:int} */
    public function coutsMensuels(): array
    {
        return [
            'loyerLandlord' => $this->loyerLandlordMensuel,
            'taxeOdp' => $this->taxeOdpMensuelle,
            'taxeMunicipale' => (new CalculateurRentabilite())->taxeMunicipaleMensuelle($this->surfaceM2, $this->taxeMunicipaleParM2),
            'electricite' => $this->electriciteMensuelle,
            'taxeFonciere' => $this->taxeFonciereMensuelle,
        ];
    }

    public function id(): ?int { return $this->id; }
    public function panneauId(): int { return $this->panneauId; }
    public function reference(): string { return $this->reference; }
    /** Code du réseau commercial (voir Reseau). */
    public function reseau(): string { return $this->reseau; }
    public function loyerLandlordMensuel(): int { return $this->loyerLandlordMensuel; }
    public function taxeOdpMensuelle(): int { return $this->taxeOdpMensuelle; }
    public function taxeMunicipaleParM2(): float { return $this->taxeMunicipaleParM2; }
    public function surfaceM2(): float { return $this->surfaceM2; }
    public function electriciteMensuelle(): int { return $this->electriciteMensuelle; }
    public function taxeFonciereMensuelle(): int { return $this->taxeFonciereMensuelle; }
    public function tarifMensuelHt(): int { return $this->tarifMensuelHt; }
}
