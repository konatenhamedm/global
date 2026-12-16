<?php

namespace App\Gestion\Application\Contrat;

final readonly class CreerContratCommande
{
    /**
     * @param list<LigneContratCommande> $lignes
     */
    public function __construct(
        public int $clientId,
        public ?string $marque,
        public ?string $termesPaiement,
        public ?string $conditionsVente,
        public float $remisePct,
        public array $lignes,
    ) {
    }
}
