<?php

namespace App\Gestion\Application\Contrat;

final readonly class LigneContratCommande
{
    public function __construct(
        public int $panneauId,
        public \DateTimeImmutable $dateDebut,
        public \DateTimeImmutable $dateFin,
        public ?int $loyerMensuelHt = null,
        public ?int $taxeOdpMensuelle = null,
        public ?int $taxeTmMensuelle = null,
        public bool $taxesEnSus = false,
    ) {
    }
}
