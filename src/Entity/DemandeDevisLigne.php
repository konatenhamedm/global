<?php

namespace App\Entity;

use App\Repository\DemandeDevisLigneRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DemandeDevisLigneRepository::class)]
#[ORM\Table(name: 'demande_devis_ligne')]
class DemandeDevisLigne
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: DemandeDevis::class, inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?DemandeDevis $demande = null;

    #[ORM\ManyToOne(targetEntity: Panneau::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Panneau $panneau = null;

    #[ORM\ManyToOne(targetEntity: Face::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Face $face = null;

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

    public function getPanneau(): ?Panneau
    {
        return $this->panneau;
    }

    public function setPanneau(?Panneau $panneau): static
    {
        $this->panneau = $panneau;

        return $this;
    }

    public function getFace(): ?Face
    {
        return $this->face;
    }

    public function setFace(?Face $face): static
    {
        $this->face = $face;

        return $this;
    }
}
