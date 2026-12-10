<?php

namespace App\Entity;

use App\Repository\DemandeDevisHistoriqueRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DemandeDevisHistoriqueRepository::class)]
#[ORM\Table(name: 'demande_devis_historique')]
class DemandeDevisHistorique
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: DemandeDevis::class, inversedBy: 'historiques')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?DemandeDevis $demande = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $ancienEtat = null;

    #[ORM\Column(length: 30)]
    private string $nouvelEtat;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: true, onDelete: 'SET NULL')]
    private ?User $auteur = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDemande(): ?DemandeDevis
    {
        return $this->demande;
    }

    public function setDemande(?DemandeDevis $demande): static
    {
        $this->demande = $demande;

        return $this;
    }

    public function getAncienEtat(): ?string
    {
        return $this->ancienEtat;
    }

    public function setAncienEtat(?string $ancienEtat): static
    {
        $this->ancienEtat = $ancienEtat;

        return $this;
    }

    public function getNouvelEtat(): string
    {
        return $this->nouvelEtat;
    }

    public function setNouvelEtat(string $nouvelEtat): static
    {
        $this->nouvelEtat = $nouvelEtat;

        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): static
    {
        $this->commentaire = $commentaire !== null ? trim($commentaire) : null;
        if ($this->commentaire === '') {
            $this->commentaire = null;
        }

        return $this;
    }

    public function getAuteur(): ?User
    {
        return $this->auteur;
    }

    public function setAuteur(?User $auteur): static
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
