<?php

namespace App\Gestion\Domain\Model;

use App\Gestion\Domain\Enum\CanalRelance;
use App\Gestion\Domain\Enum\CibleRelance;

/** Historique des relances client (contrats, propositions, rapports de pose). */
class Relance
{
    private ?int $id = null;
    private \DateTimeImmutable $date;

    public function __construct(
        private CibleRelance $cible,
        private int $cibleId,
        private CanalRelance $canal,
        private ?string $note,
        private ?string $auteurNom,
    ) {
        $this->date = new \DateTimeImmutable();
    }

    public function id(): ?int { return $this->id; }
    public function cible(): CibleRelance { return $this->cible; }
    public function cibleId(): int { return $this->cibleId; }
    public function canal(): CanalRelance { return $this->canal; }
    public function note(): ?string { return $this->note; }
    public function auteurNom(): ?string { return $this->auteurNom; }
    public function date(): \DateTimeImmutable { return $this->date; }
}
