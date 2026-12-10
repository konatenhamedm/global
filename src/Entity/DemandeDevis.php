<?php

namespace App\Entity;

use App\Repository\DemandeDevisRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DemandeDevisRepository::class)]
#[ORM\Table(name: 'demande_devis')]
#[ORM\HasLifecycleCallbacks]
class DemandeDevis
{
    public const ETAT_RECUE = 'RECUE';
    public const ETAT_EN_COURS = 'EN_COURS';
    public const ETAT_DEVIS_ENVOYE = 'DEVIS_ENVOYE';
    public const ETAT_ACCEPTEE = 'ACCEPTEE';
    public const ETAT_REFUSEE = 'REFUSEE';
    public const ETAT_ANNULEE = 'ANNULEE';

    public const ETATS = [
        self::ETAT_RECUE => 'Reçue',
        self::ETAT_EN_COURS => 'En cours de traitement',
        self::ETAT_DEVIS_ENVOYE => 'Devis envoyé',
        self::ETAT_ACCEPTEE => 'Acceptée',
        self::ETAT_REFUSEE => 'Refusée',
        self::ETAT_ANNULEE => 'Annulée',
    ];

    public const DUREES_AUTORISEES = [1, 2, 3, 6, 12];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $numero = null;

    #[ORM\Column(length: 100)]
    private ?string $prenom = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $entreprise = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    #[ORM\Column(length: 30)]
    private ?string $telephone = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateDebutSouhaitee = null;

    #[ORM\Column(nullable: true)]
    private ?int $dureeMois = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $dureeLibelle = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $message = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $consentementAt = null;

    #[ORM\ManyToOne(targetEntity: Client::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Client $client = null;

    #[ORM\Column(length: 30, options: ['default' => self::ETAT_RECUE])]
    private string $etat = self::ETAT_RECUE;

    #[ORM\Column(length: 50, options: ['default' => 'site'])]
    private string $source = 'site';

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $ip = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'traite_par_id', nullable: true, onDelete: 'SET NULL')]
    private ?User $traitePar = null;

    #[ORM\ManyToOne(targetEntity: Commande::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Commande $commande = null;

    /**
     * @var Collection<int, DemandeDevisLigne>
     */
    #[ORM\OneToMany(targetEntity: DemandeDevisLigne::class, mappedBy: 'demande', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    /**
     * @var Collection<int, DemandeDevisHistorique>
     */
    #[ORM\OneToMany(targetEntity: DemandeDevisHistorique::class, mappedBy: 'demande', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $historiques;

    public function __construct()
    {
        $this->lignes = new ArrayCollection();
        $this->historiques = new ArrayCollection();
        $this->etat = self::ETAT_RECUE;
        $this->source = 'site';
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        if ($this->createdAt === null) {
            $this->createdAt = $now;
        }
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): static
    {
        $this->numero = $numero;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = trim($prenom);

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = trim($nom);

        return $this;
    }

    public function getEntreprise(): ?string
    {
        return $this->entreprise;
    }

    public function setEntreprise(?string $entreprise): static
    {
        $this->entreprise = $entreprise !== null ? trim($entreprise) : null;
        if ($this->entreprise === '') {
            $this->entreprise = null;
        }

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = trim($email);

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): static
    {
        $this->telephone = trim($telephone);

        return $this;
    }

    public function getDateDebutSouhaitee(): ?\DateTimeImmutable
    {
        return $this->dateDebutSouhaitee;
    }

    public function setDateDebutSouhaitee(?\DateTimeImmutable $dateDebutSouhaitee): static
    {
        $this->dateDebutSouhaitee = $dateDebutSouhaitee;

        return $this;
    }

    public function getDureeMois(): ?int
    {
        return $this->dureeMois;
    }

    public function setDureeMois(?int $dureeMois): static
    {
        $this->dureeMois = $dureeMois;

        return $this;
    }

    public function getDureeLibelle(): ?string
    {
        return $this->dureeLibelle;
    }

    public function setDureeLibelle(?string $dureeLibelle): static
    {
        $this->dureeLibelle = $dureeLibelle !== null ? trim($dureeLibelle) : null;
        if ($this->dureeLibelle === '') {
            $this->dureeLibelle = null;
        }

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): static
    {
        $this->message = $message !== null ? trim($message) : null;
        if ($this->message === '') {
            $this->message = null;
        }

        return $this;
    }

    public function getConsentementAt(): ?\DateTimeImmutable
    {
        return $this->consentementAt;
    }

    public function setConsentementAt(\DateTimeImmutable $consentementAt): static
    {
        $this->consentementAt = $consentementAt;

        return $this;
    }

    public function getClient(): ?Client
    {
        return $this->client;
    }

    public function setClient(?Client $client): static
    {
        $this->client = $client;

        return $this;
    }

    public function getEtat(): string
    {
        return $this->etat;
    }

    public function getEtatLibelle(): string
    {
        return self::ETATS[$this->etat] ?? $this->etat;
    }

    public function setEtat(string $etat): static
    {
        $this->etat = $etat;

        return $this;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function setSource(?string $source): static
    {
        $clean = $source !== null ? trim($source) : '';
        $this->source = $clean !== '' ? $clean : 'site';

        return $this;
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function setIp(?string $ip): static
    {
        $this->ip = $ip;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getTraitePar(): ?User
    {
        return $this->traitePar;
    }

    public function setTraitePar(?User $traitePar): static
    {
        $this->traitePar = $traitePar;

        return $this;
    }

    public function getCommande(): ?Commande
    {
        return $this->commande;
    }

    public function setCommande(?Commande $commande): static
    {
        $this->commande = $commande;

        return $this;
    }

    /**
     * @return Collection<int, DemandeDevisLigne>
     */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(DemandeDevisLigne $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setDemande($this);
        }

        return $this;
    }

    public function removeLigne(DemandeDevisLigne $ligne): static
    {
        if ($this->lignes->removeElement($ligne) && $ligne->getDemande() === $this) {
            $ligne->setDemande(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, DemandeDevisHistorique>
     */
    public function getHistoriques(): Collection
    {
        return $this->historiques;
    }

    public function addHistorique(DemandeDevisHistorique $historique): static
    {
        if (!$this->historiques->contains($historique)) {
            $this->historiques->add($historique);
            $historique->setDemande($this);
        }

        return $this;
    }
}
