<?php

namespace App\Gestion\Domain\Service;

final class CalculateurOccupation
{
    /** Taux d'occupation en % (0 si le réseau est vide). */
    public function taux(int $occupes, int $total): float
    {
        return $total <= 0 ? 0.0 : round(min($occupes, $total) / $total * 100, 1);
    }
}
