<?php

namespace App\Gestion\Application\Impression;

final readonly class CommanderImpressionCommande
{
    public function __construct(
        public int $clientId,
        public int $panneauId,
        public int $montantImpressionHt,
        public int $montantPoseHt,
        public ?string $format,
        public ?float $largeurM,
        public ?float $hauteurM,
        public ?string $caracteristiquesBache,
        public ?string $conditionsVente,
        public int $coutProductionHt = 0,
        public ?int $contratId = null,
    ) {
    }
}
