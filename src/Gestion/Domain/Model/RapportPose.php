<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Exception\DomainException;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/** Rapport de pose : regroupe les poses d'un même client ; suivi de l'envoi et de la validation du client. */
class RapportPose
{
    private ?int $id = null;
    /** @var Collection<int, CommandeImpression> */
    private Collection $commandes;
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $envoyeLe = null;
    private ?string $envoyeA = null;
    private ?\DateTimeImmutable $valideLe = null;
    private ?string $validationNote = null;
    private ?string $validationPreuve = null;

    public function __construct(private string $numero, private int $clientId, private string $clientNom)
    {
        $this->commandes = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function ajouterCommande(CommandeImpression $c): void
    {
        if ($c->clientId() !== $this->clientId) {
            throw new DomainException('Un rapport ne peut regrouper que des poses du même client.', 'client_different');
        }
        if (!$c->photosCompletes()) {
            throw new DomainException(sprintf('Le panneau %s n\'a pas ses 3 photos (près, mi-chemin, loin).', $c->panneauReference()), 'photos_incompletes');
        }
        if ($c->rapport() !== null && $c->rapport() !== $this) {
            throw new DomainException(sprintf('Le panneau %s figure déjà dans un autre rapport.', $c->panneauReference()), 'deja_rapporte');
        }
        if (!$this->commandes->contains($c)) {
            $this->commandes->add($c);
            $c->rattacherAuRapport($this);
        }
    }

    public function marquerEnvoye(string $destinataire): void
    {
        if ($this->commandes->isEmpty()) {
            throw new DomainException('Le rapport est vide.', 'rapport_vide');
        }
        $this->envoyeLe = new \DateTimeImmutable();
        $this->envoyeA = $destinataire;
    }

    /** Conserve la validation du client (date, commentaire, preuve éventuelle) — exigence du cahier des charges. */
    public function enregistrerValidation(?string $note, ?string $preuve = null): void
    {
        if ($this->envoyeLe === null) {
            throw new DomainException('Envoyez d\'abord le rapport au client.', 'non_envoye');
        }
        $this->valideLe = new \DateTimeImmutable();
        $this->validationNote = $note;
        $this->validationPreuve = $preuve ?? $this->validationPreuve;
    }

    public function id(): ?int { return $this->id; }
    public function numero(): string { return $this->numero; }
    public function clientId(): int { return $this->clientId; }
    public function clientNom(): string { return $this->clientNom; }
    /** @return Collection<int, CommandeImpression> */
    public function commandes(): Collection { return $this->commandes; }
    public function createdAt(): \DateTimeImmutable { return $this->createdAt; }
    public function envoyeLe(): ?\DateTimeImmutable { return $this->envoyeLe; }
    public function envoyeA(): ?string { return $this->envoyeA; }
    public function valideLe(): ?\DateTimeImmutable { return $this->valideLe; }
    public function validationNote(): ?string { return $this->validationNote; }
    public function validationPreuve(): ?string { return $this->validationPreuve; }
}
