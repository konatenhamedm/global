<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Enum\ModePaiement;
use App\Gestion\Domain\Enum\StatutContrat;
use App\Gestion\Domain\Enum\StatutPaiement;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Service\CalculateurProforma;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/** Contrat de publicité : location d'un ou plusieurs panneaux pour un client (modèle « Contrat de publicité »). */
class ContratLocation
{
    private ?int $id = null;
    /** @var Collection<int, ContratLigne> */
    private Collection $lignes;
    /** @var Collection<int, PaiementContrat> */
    private Collection $paiements;
    private StatutContrat $statut = StatutContrat::BROUILLON;
    private StatutPaiement $statutPaiement = StatutPaiement::EN_ATTENTE;
    private int $montantPaye = 0;
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $envoyeLe = null;
    private ?\DateTimeImmutable $signeLe = null;

    public function __construct(
        private string $numero,
        private int $clientId,
        private string $clientNom,
        private ?string $clientContact,
        private ?string $marque,
        private ?string $commercialNom,
        private ?string $termesPaiement,
        private ?string $conditionsVente,
        private float $remisePct = 0.0,
    ) {
        if ($remisePct < 0 || $remisePct > 100) {
            throw new DomainException('La remise doit être comprise entre 0 et 100 %.', 'remise_invalide');
        }
        $this->lignes = new ArrayCollection();
        $this->paiements = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function ajouterLigne(ContratLigne $l): void
    {
        if ($this->statut === StatutContrat::ANNULE) {
            throw new DomainException('Un contrat annulé ne peut plus être modifié.', 'contrat_annule');
        }
        foreach ($this->lignes as $existante) {
            if ($existante->panneauId() === $l->panneauId() && $existante->periode()->chevauche($l->periode())) {
                throw new DomainException(sprintf('Le panneau %s est déjà loué sur cette période dans ce contrat.', $l->reference()), 'panneau_double');
            }
        }
        $l->attacherA($this);
        $this->lignes->add($l);
    }

    public function envoyer(): void
    {
        if ($this->lignes->isEmpty()) {
            throw new DomainException('Ajoutez au moins un panneau avant d\'envoyer le contrat.', 'contrat_vide');
        }
        if ($this->statut !== StatutContrat::BROUILLON) {
            throw new DomainException('Ce contrat a déjà été envoyé.', 'transition_invalide');
        }
        $this->statut = StatutContrat::EN_ATTENTE;
        $this->envoyeLe = new \DateTimeImmutable();
    }

    public function marquerSigne(): void
    {
        if ($this->statut === StatutContrat::ANNULE) {
            throw new DomainException('Un contrat annulé ne peut pas être signé.', 'transition_invalide');
        }
        $this->statut = StatutContrat::SIGNE;
        $this->signeLe = new \DateTimeImmutable();
        $this->envoyeLe ??= $this->signeLe;
    }

    public function annuler(): void
    {
        $this->statut = StatutContrat::ANNULE;
    }

    /** Enregistre un encaissement (avec son historique) ; le statut de paiement se déduit du cumul. */
    public function enregistrerPaiement(int $montant, ?\DateTimeInterface $date = null, ModePaiement $mode = ModePaiement::VIREMENT, ?string $reference = null, ?string $note = null, ?string $par = null): PaiementContrat
    {
        if ($montant <= 0) {
            throw new DomainException('Le montant du paiement doit être positif.', 'montant_invalide');
        }
        if ($this->statut === StatutContrat::ANNULE) {
            throw new DomainException('Ce contrat est annulé : aucun paiement ne peut être enregistré.', 'contrat_annule');
        }
        $du = $this->montantTotalTtc();
        if ($this->montantPaye + $montant > $du) {
            throw new DomainException(sprintf('Le paiement dépasse le solde dû (%d F CFA).', $du - $this->montantPaye), 'paiement_excessif');
        }
        $date = \DateTimeImmutable::createFromInterface($date ?? new \DateTimeImmutable())->setTime(0, 0);
        if ($date >= new \DateTimeImmutable('tomorrow')) {
            throw new DomainException('La date du paiement ne peut pas être dans le futur.', 'date_future');
        }
        $p = new PaiementContrat($montant, $date, $mode, $reference, $note, $par);
        $p->attacherA($this);
        $this->paiements->add($p);
        $this->recalculerPaiements();

        return $p;
    }

    /** Annule un encaissement saisi par erreur ; le cumul et le statut sont recalculés. */
    public function annulerPaiement(int $paiementId): void
    {
        foreach ($this->paiements as $p) {
            if ($p->id() === $paiementId) {
                $this->paiements->removeElement($p);
                $this->recalculerPaiements();

                return;
            }
        }
        throw \App\Gestion\Domain\Exception\NotFoundException::of('Paiement', $paiementId);
    }

    private function recalculerPaiements(): void
    {
        $this->montantPaye = array_sum($this->paiements->map(fn (PaiementContrat $p) => $p->montant())->toArray());
        $this->statutPaiement = $this->montantPaye <= 0 ? StatutPaiement::EN_ATTENTE : ($this->montantPaye >= $this->montantTotalTtc() ? StatutPaiement::PAYE : StatutPaiement::PARTIEL);
    }

    public function montantLocationBrutHt(): int
    {
        return array_sum($this->lignes->map(fn (ContratLigne $l) => $l->montantLocationHt())->toArray());
    }

    public function montantRemise(): int { return (int) round($this->montantLocationBrutHt() * $this->remisePct / 100); }
    public function montantLocationHt(): int { return $this->montantLocationBrutHt() - $this->montantRemise(); }
    public function montantTaxesEnSus(): int
    {
        return array_sum($this->lignes->map(fn (ContratLigne $l) => $l->montantTaxesEnSus())->toArray());
    }

    /** MONTANT TOTAL DU CONTRAT HT : location après remise + taxes ODP/TM facturées en sus. */
    public function montantTotalHt(): int { return $this->montantLocationHt() + $this->montantTaxesEnSus(); }

    /** TTC = HT + TVA 18 % + TSP 3 % (sur la location) ; les taxes ODP/TM refacturées ne portent pas de TVA. */
    public function montantTotalTtc(): int
    {
        $loc = $this->montantLocationHt();

        return $loc + CalculateurProforma::arrondi($loc * CalculateurProforma::TVA) + CalculateurProforma::arrondi($loc * CalculateurProforma::TSP) + $this->montantTaxesEnSus();
    }

    public function loyerMensuelHt(): int
    {
        return array_sum($this->lignes->map(fn (ContratLigne $l) => $l->loyerMensuelHt())->toArray());
    }

    public function dateDebut(): ?\DateTimeImmutable
    {
        $d = $this->lignes->map(fn (ContratLigne $l) => $l->dateDebut())->toArray();

        return $d ? min($d) : null;
    }

    public function dateFin(): ?\DateTimeImmutable
    {
        $d = $this->lignes->map(fn (ContratLigne $l) => $l->dateFin())->toArray();

        return $d ? max($d) : null;
    }

    public function id(): ?int { return $this->id; }
    public function numero(): string { return $this->numero; }
    public function clientId(): int { return $this->clientId; }
    public function clientNom(): string { return $this->clientNom; }
    public function clientContact(): ?string { return $this->clientContact; }
    public function marque(): ?string { return $this->marque; }
    public function commercialNom(): ?string { return $this->commercialNom; }
    public function termesPaiement(): ?string { return $this->termesPaiement; }
    public function conditionsVente(): ?string { return $this->conditionsVente; }
    public function remisePct(): float { return $this->remisePct; }
    /** @return Collection<int, ContratLigne> */
    public function lignes(): Collection { return $this->lignes; }
    /** @return Collection<int, PaiementContrat> */
    public function paiements(): Collection { return $this->paiements; }
    public function statut(): StatutContrat { return $this->statut; }
    public function statutPaiement(): StatutPaiement { return $this->statutPaiement; }
    public function montantPaye(): int { return $this->montantPaye; }
    public function createdAt(): \DateTimeImmutable { return $this->createdAt; }
    public function envoyeLe(): ?\DateTimeImmutable { return $this->envoyeLe; }
    public function signeLe(): ?\DateTimeImmutable { return $this->signeLe; }
}
