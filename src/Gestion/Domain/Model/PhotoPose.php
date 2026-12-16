<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Enum\TypePhoto;

class PhotoPose
{
    private ?int $id = null;
    private ?CommandeImpression $commande = null;
    private \DateTimeImmutable $createdAt;

    public function __construct(private TypePhoto $type, private string $chemin, private ?string $nomOriginal = null)
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function attacherA(CommandeImpression $c): void { $this->commande = $c; }
    public function remplacer(string $chemin, ?string $nomOriginal): void { $this->chemin = $chemin; $this->nomOriginal = $nomOriginal; }
    public function id(): ?int { return $this->id; }
    public function type(): TypePhoto { return $this->type; }
    public function chemin(): string { return $this->chemin; }
    public function nomOriginal(): ?string { return $this->nomOriginal; }
    public function createdAt(): \DateTimeImmutable { return $this->createdAt; }
}
