<?php

namespace App\Gestion\Domain\Repository;

use App\Gestion\Domain\Model\FichePanneau;

interface FichePanneauRepository
{
    public function save(FichePanneau $e): void;

    public function findByPanneauId(int $panneauId): ?FichePanneau;
}
