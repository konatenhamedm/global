<?php

namespace App\Gestion\Application\Port;

final readonly class PanneauInfo
{
    public function __construct(
        public int $id,
        public string $reference,
        public ?string $emplacement,
        public ?string $format,
        public ?string $eclairage,
        public ?float $surfaceM2,
        public ?int $tarifMensuel,
    ) {
    }
}
