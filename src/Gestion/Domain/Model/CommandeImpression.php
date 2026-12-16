<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Enum\StatutPaiement;
use App\Gestion\Domain\Enum\StatutPose;
use App\Gestion\Domain\Enum\TypePhoto;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Service\CalculateurProforma;
use App\Gestion\Domain\Service\CalculateurRentabilite;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/** Commande d'impression d'un visuel + suivi de sa pose par le département opération. */
class CommandeImpression
{
    private ?int $id = null;
    /** @var Collection<int, PhotoPose> */
    private Collection $photos;
    private StatutPose $statutPose = StatutPose::A_PLANIFIER;
    private StatutPaiement $statutPaiement = StatutPaiement::EN_ATTENTE;
    private int $montantPaye = 0;
    private ?\DateTimeImmutable $datePosePrevue = null;
    private ?\DateTimeImmutable $dateRetraitPrevue = null;
    private ?\DateTimeImmutable $datePoseReelle = null;
    private ?\DateTimeImmutable $dateRetraitReel = null;
    private ?RapportPose $rapport = null;
    private \DateTimeImmutable $createdAt;

    public function __construct(
        private string $numero,
        private int $clientId,
        private string $clientNom,
        private ?string $clientContact,
        private int $panneauId,
        private string $panneauReference,
        private int $montantImpressionHt,
        private int $montantPoseHt,
        private ?string $format,
        private ?float $largeurM,
        private ?float $hauteurM,
        private ?string $caracteristiquesBache,
        private ?string $conditionsVente,
        private int $coutProductionHt = 0,
        private ?int $contratId = null,
    ) {
        foreach ([$montantImpressionHt, $montantPoseHt, $coutProductionHt] as $m) {
            if ($m < 0) {
                throw new DomainException('Les montants ne peuvent pas être négatifs.', 'montant_negatif');
            }
        }
        if (($largeurM !== null && $largeurM <= 0) || ($hauteurM !== null && $hauteurM <= 0)) {
            throw new DomainException('Les dimensions du visuel doivent être positives.', 'dimensions_invalides');
        }
        $this->photos = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function planifier(\DateTimeInterface $pose, \DateTimeInterface $retrait): void
    {
        $p = \DateTimeImmutable::createFromInterface($pose)->setTime(0, 0);
        $r = \DateTimeImmutable::createFromInterface($retrait)->setTime(0, 0);
        if ($r < $p) {
            throw new DomainException('La date de retrait ne peut pas précéder la date de pose.', 'periode_invalide');
        }
        if (in_array($this->statutPose, [StatutPose::POSEE, StatutPose::RETIREE], true)) {
            throw new DomainException('La pose a déjà eu lieu.', 'transition_invalide');
        }
        $this->datePosePrevue = $p;
        $this->dateRetraitPrevue = $r;
        $this->statutPose = StatutPose::PLANIFIEE;
    }

    public function marquerPosee(?\DateTimeInterface $le = null): void
    {
        if ($this->statutPose === StatutPose::RETIREE) {
            throw new DomainException('Le visuel est déjà retiré.', 'transition_invalide');
        }
        $this->datePoseReelle = \DateTimeImmutable::createFromInterface($le ?? new \DateTimeImmutable())->setTime(0, 0);
        $this->statutPose = StatutPose::POSEE;
    }

    public function marquerRetiree(?\DateTimeInterface $le = null): void
    {
        if ($this->statutPose !== StatutPose::POSEE) {
            throw new DomainException('Seul un visuel posé peut être retiré.', 'transition_invalide');
        }
        $this->dateRetraitReel = \DateTimeImmutable::createFromInterface($le ?? new \DateTimeImmutable())->setTime(0, 0);
        $this->statutPose = StatutPose::RETIREE;
    }

    /** Une seule photo par type : une nouvelle prise remplace la précédente. */
    public function ajouterPhoto(TypePhoto $type, string $chemin, ?string $nomOriginal = null): PhotoPose
    {
        foreach ($this->photos as $p) {
            if ($p->type() === $type) {
                $p->remplacer($chemin, $nomOriginal);

                return $p;
            }
        }
        $photo = new PhotoPose($type, $chemin, $nomOriginal);
        $photo->attacherA($this);
        $this->photos->add($photo);

        return $photo;
    }

    /** Le rapport de pose exige les trois vues du panneau. */
    public function photosCompletes(): bool
    {
        return count(array_unique($this->photos->map(fn (PhotoPose $p) => $p->type()->value)->toArray())) === count(TypePhoto::cases());
    }

    public function photo(TypePhoto $t): ?PhotoPose
    {
        foreach ($this->photos as $p) {
            if ($p->type() === $t) {
                return $p;
            }
        }

        return null;
    }

    public function rattacherAuRapport(RapportPose $r): void { $this->rapport = $r; }

    public function enregistrerPaiement(int $montant): void
    {
        if ($montant <= 0) {
            throw new DomainException('Le montant du paiement doit être positif.', 'montant_invalide');
        }
        $du = $this->montantTtc();
        if ($this->montantPaye + $montant > $du) {
            throw new DomainException(sprintf('Le paiement dépasse le solde dû (%d F CFA).', $du - $this->montantPaye), 'paiement_excessif');
        }
        $this->montantPaye += $montant;
        $this->statutPaiement = $this->montantPaye >= $du ? StatutPaiement::PAYE : StatutPaiement::PARTIEL;
    }

    /** La pose n'est pas facturée dans cette commande : seule l'impression l'est (+ TVA 18 %). */
    public function montantTtc(): int { return $this->montantImpressionHt + CalculateurProforma::arrondi($this->montantImpressionHt * CalculateurProforma::TVA); }

    /** @return array{vente:int, couts:int, marge:int, taux:?float} */
    public function rentabilite(): array
    {
        return (new CalculateurRentabilite())->impressionEtPose($this->montantImpressionHt, $this->montantPoseHt, $this->coutProductionHt);
    }

    public function id(): ?int { return $this->id; }
    public function numero(): string { return $this->numero; }
    public function clientId(): int { return $this->clientId; }
    public function clientNom(): string { return $this->clientNom; }
    public function clientContact(): ?string { return $this->clientContact; }
    public function panneauId(): int { return $this->panneauId; }
    public function panneauReference(): string { return $this->panneauReference; }
    public function montantImpressionHt(): int { return $this->montantImpressionHt; }
    public function montantPoseHt(): int { return $this->montantPoseHt; }
    public function coutProductionHt(): int { return $this->coutProductionHt; }
    public function format(): ?string { return $this->format; }
    public function largeurM(): ?float { return $this->largeurM; }
    public function hauteurM(): ?float { return $this->hauteurM; }
    public function caracteristiquesBache(): ?string { return $this->caracteristiquesBache; }
    public function conditionsVente(): ?string { return $this->conditionsVente; }
    public function contratId(): ?int { return $this->contratId; }
    /** @return Collection<int, PhotoPose> */
    public function photos(): Collection { return $this->photos; }
    public function statutPose(): StatutPose { return $this->statutPose; }
    public function statutPaiement(): StatutPaiement { return $this->statutPaiement; }
    public function montantPaye(): int { return $this->montantPaye; }
    public function datePosePrevue(): ?\DateTimeImmutable { return $this->datePosePrevue; }
    public function dateRetraitPrevue(): ?\DateTimeImmutable { return $this->dateRetraitPrevue; }
    public function datePoseReelle(): ?\DateTimeImmutable { return $this->datePoseReelle; }
    public function dateRetraitReel(): ?\DateTimeImmutable { return $this->dateRetraitReel; }
    public function rapport(): ?RapportPose { return $this->rapport; }
    public function createdAt(): \DateTimeImmutable { return $this->createdAt; }
}
