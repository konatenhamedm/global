<?php

namespace App\Gestion\Domain\Model;

/** Proforma enregistrée : la saisie complète (JSON) est conservée pour pouvoir la rouvrir, la modifier et régénérer PDF/Excel à l'identique. */
class Proforma
{
    private ?int $id = null;
    private \DateTimeImmutable $creeLe;
    private \DateTimeImmutable $modifieLe;

    /** @param array<string,mixed> $donnees */
    public function __construct(private string $numero, private string $type, private ?int $clientId, private string $clientNom, private array $donnees, private int $totalTtc, private ?string $auteurNom)
    {
        $this->creeLe = $this->modifieLe = new \DateTimeImmutable();
    }

    /** @param array<string,mixed> $donnees */
    public function modifier(string $type, ?int $clientId, string $clientNom, array $donnees, int $totalTtc): void
    {
        $this->type = $type;
        $this->clientId = $clientId;
        $this->clientNom = $clientNom;
        $this->donnees = $donnees;
        $this->totalTtc = $totalTtc;
        $this->modifieLe = new \DateTimeImmutable();
    }

    public function id(): ?int { return $this->id; }
    public function numero(): string { return $this->numero; }
    public function type(): string { return $this->type; }
    public function clientId(): ?int { return $this->clientId; }
    public function clientNom(): string { return $this->clientNom; }
    /** @return array<string,mixed> */
    public function donnees(): array { return $this->donnees; }
    public function totalTtc(): int { return $this->totalTtc; }
    public function auteurNom(): ?string { return $this->auteurNom; }
    public function creeLe(): \DateTimeImmutable { return $this->creeLe; }
    public function modifieLe(): \DateTimeImmutable { return $this->modifieLe; }
}
