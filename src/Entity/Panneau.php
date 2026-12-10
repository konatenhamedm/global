<?php

namespace App\Entity;

use App\Repository\PanneauRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups as Group;


#[ORM\Entity(repositoryClass: PanneauRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Panneau
{
    use TraitEntity; 

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Group(["group1","group_commande"])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Group(["group1","group_commande"])]
    private ?string $code = null;

    #[ORM\Column(length: 255, unique: true, nullable: true)]
    private ?string $slug = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Group(["group1"])]
    private ?string $gpsLong = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Group(["group1"])]
    private ?string $gpsLat = null;

    #[ORM\Column(options: ["default" => true])]
    private bool $gpsConfirme = true;

    #[ORM\Column(length: 255, nullable: true)]
    #[Group(["group1", "group_commande"])]
    private ?string $commune = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Group(["group1"])]
    private ?string $gamme = null;

    #[ORM\Column(nullable: true)]
    #[Group(["group1"])]
    private ?int $trafic = null;

    #[ORM\Column(nullable: true)]
    private ?bool $disponible = null;

    #[ORM\Column(options: ["default" => false])]
    private bool $vedette = false;

    #[ORM\Column(options: ["default" => true])]
    private bool $actif = true;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $tarifMensuel = null;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $surface = null;

    #[ORM\ManyToOne(targetEntity: Fichier::class, cascade: ["persist"], fetch: "EAGER")]
    #[ORM\JoinColumn(nullable: true, onDelete: "SET NULL")]
    #[Group(["fichier", "group1"])]
    private ?Fichier $vignette = null;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1"])]
    private ?Type $type = null;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1"])]
    private ?SousType $sousType = null;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1"])]
    private ?Taille $taille = null;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1"])]
    private ?Illumination $illumination = null;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1","group_commande"])]
    private ?Localite $localite = null;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1"])]
    private ?Superficie $superficie = null;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1"])]
    private ?Orientation $orientation = null;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1"])]
    private ?Substrat $substrat = null;

    /**
     * @var Collection<int, Face>
     */
    #[ORM\OneToMany(targetEntity: Face::class, mappedBy: 'panneau', orphanRemoval: true, cascade: ['persist'])]
    #[Group(["group1"])]
    private Collection $faces;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1","group_commande"])]
    private ?Specification $specification = null;

  

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Group(["group1"])]
    private ?string $localisation = null;

    #[ORM\ManyToOne(inversedBy: 'panneaus')]
    #[Group(["group1"])]
    private ?Zone $zone = null;

    public function __construct()
    {
        $this->faces = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public static function slugify(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', trim($text));
        $source = $ascii !== false ? $ascii : trim($text);
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $source));
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : null;
    }

    #[Group(["group1", "group_commande"])]
    public function getSlug(): ?string
    {
        if ($this->slug !== null && trim($this->slug) !== '') {
            return $this->slug;
        }

        return self::slugify($this->code);
    }

    public function setSlug(?string $slug): static
    {
        $this->slug = $slug !== null ? self::slugify($slug) : null;

        return $this;
    }

    public function getGpsLong(): ?string
    {
        return $this->gpsLong;
    }

    public function setGpsLong(?string $gpsLong): static
    {
        $this->gpsLong = $gpsLong;

        return $this;
    }

    public function getGpsLat(): ?string
    {
        return $this->gpsLat;
    }

    public function setGpsLat(?string $gpsLat): static
    {
        $this->gpsLat = $gpsLat;

        return $this;
    }

    #[Group(["group1"])]
    public function isGpsConfirme(): bool
    {
        if (!$this->gpsConfirme) {
            return false;
        }

        return $this->gpsLat !== null && trim($this->gpsLat) !== ''
            && $this->gpsLong !== null && trim($this->gpsLong) !== '';
    }

    public function setGpsConfirme(bool $gpsConfirme): static
    {
        $this->gpsConfirme = $gpsConfirme;

        return $this;
    }

    public function getCommune(): ?string
    {
        return $this->commune;
    }

    public function setCommune(?string $commune): static
    {
        $this->commune = $commune !== null ? trim($commune) : null;
        if ($this->commune === '') {
            $this->commune = null;
        }

        return $this;
    }

    public function getGamme(): ?string
    {
        return $this->gamme;
    }

    public function setGamme(?string $gamme): static
    {
        $this->gamme = $gamme !== null ? trim($gamme) : null;
        if ($this->gamme === '') {
            $this->gamme = null;
        }

        return $this;
    }

    public function getTrafic(): ?int
    {
        return $this->trafic;
    }

    public function setTrafic(?int $trafic): static
    {
        $this->trafic = $trafic;

        return $this;
    }

    #[Group(["group1"])]
    public function isDisponible(): bool
    {
        if ($this->disponible !== null) {
            return $this->disponible;
        }

        if ($this->faces->isEmpty()) {
            return true;
        }

        $today = new \DateTimeImmutable();
        foreach ($this->faces as $face) {
            if (!$face->isOccupiedOn($today)) {
                return true;
            }
        }

        return false;
    }

    public function setDisponible(?bool $disponible): static
    {
        $this->disponible = $disponible;

        return $this;
    }

    #[Group(["group1"])]
    public function isVedette(): bool
    {
        return $this->vedette;
    }

    public function setVedette(bool $vedette): static
    {
        $this->vedette = $vedette;

        return $this;
    }

    #[Group(["group1"])]
    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    #[Group(["group1", "group_commande"])]
    public function getTarifMensuel(): ?float
    {
        if ($this->tarifMensuel !== null) {
            return $this->tarifMensuel;
        }

        $minPrix = null;
        foreach ($this->faces as $face) {
            $raw = $face->getPrix();
            if ($raw !== null && is_numeric($raw)) {
                $val = (float) $raw;
                if ($val > 0 && ($minPrix === null || $val < $minPrix)) {
                    $minPrix = $val;
                }
            }
        }

        return $minPrix;
    }

    public function setTarifMensuel(?float $tarifMensuel): static
    {
        $this->tarifMensuel = $tarifMensuel;

        return $this;
    }

    #[Group(["group1"])]
    public function getSurface(): ?float
    {
        if ($this->surface !== null) {
            return $this->surface;
        }

        $dimension = $this->taille?->getDimension();
        if ($dimension !== null && preg_match('/(\d+(?:[.,]\d+)?)\s*[xX*×]\s*(\d+(?:[.,]\d+)?)/u', $dimension, $m)) {
            $l = (float) str_replace(',', '.', $m[1]);
            $h = (float) str_replace(',', '.', $m[2]);
            if ($l > 0 && $h > 0) {
                return round($l * $h, 2);
            }
        }

        $supLibelle = $this->superficie?->getLibelle();
        if ($supLibelle !== null && preg_match('/(\d+(?:[.,]\d+)?)/', $supLibelle, $m)) {
            $val = (float) str_replace(',', '.', $m[1]);
            if ($val > 0) {
                return round($val, 2);
            }
        }

        return null;
    }

    public function setSurface(?float $surface): static
    {
        $this->surface = $surface;

        return $this;
    }

    public function getVignette(): ?Fichier
    {
        return $this->vignette;
    }

    public function setVignette(?Fichier $vignette): static
    {
        $this->vignette = $vignette;

        return $this;
    }

    public function getType(): ?Type
    {
        return $this->type;
    }

    public function setType(?Type $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getSousType(): ?SousType
    {
        return $this->sousType;
    }

    public function setSousType(?SousType $sousType): static
    {
        $this->sousType = $sousType;

        return $this;
    }

    public function getTaille(): ?Taille
    {
        return $this->taille;
    }

    public function setTaille(?Taille $taille): static
    {
        $this->taille = $taille;

        return $this;
    }

    public function getIllumination(): ?Illumination
    {
        return $this->illumination;
    }

    public function setIllumination(?Illumination $illumination): static
    {
        $this->illumination = $illumination;

        return $this;
    }

    public function getLocalite(): ?Localite
    {
        return $this->localite;
    }

    public function setLocalite(?Localite $localite): static
    {
        $this->localite = $localite;

        return $this;
    }

    public function getSuperficie(): ?Superficie
    {
        return $this->superficie;
    }

    public function setSuperficie(?Superficie $superficie): static
    {
        $this->superficie = $superficie;

        return $this;
    }

    public function getOrientation(): ?Orientation
    {
        return $this->orientation;
    }

    public function setOrientation(?Orientation $orientation): static
    {
        $this->orientation = $orientation;

        return $this;
    }

    public function getSubstrat(): ?Substrat
    {
        return $this->substrat;
    }

    public function setSubstrat(?Substrat $substrat): static
    {
        $this->substrat = $substrat;

        return $this;
    }

    /**
     * @return Collection<int, Face>
     */
    public function getFaces(): Collection
    {
        return $this->faces;
    }

    public function addFace(Face $face): static
    {
        if (!$this->faces->contains($face)) {
            $this->faces->add($face);
            $face->setPanneau($this);
        }

        return $this;
    }

    public function removeFace(Face $face): static
    {
        if ($this->faces->removeElement($face)) {
            // set the owning side to null (unless already changed)
            if ($face->getPanneau() === $this) {
                $face->setPanneau(null);
            }
        }

        return $this;
    }

    public function getSpecification(): ?Specification
    {
        return $this->specification;
    }

    public function setSpecification(?Specification $specification): static
    {
        $this->specification = $specification;

        return $this;
    }


    public function getLocalisation(): ?string
    {
        return $this->localisation;
    }

    public function setLocalisation(?string $localisation): static
    {
        $this->localisation = $localisation;

        return $this;
    }

    public function getZone(): ?Zone
    {
        return $this->zone;
    }

    public function setZone(?Zone $zone): static
    {
        $this->zone = $zone;

        return $this;
    }
}
