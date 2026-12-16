<?php

namespace App\Gestion\Domain\Repository;

use App\Gestion\Domain\Enum\CibleRelance;
use App\Gestion\Domain\Model\Relance;

interface RelanceRepository
{
    public function save(Relance $r): void;

    /** @return list<Relance> du plus récent au plus ancien */
    public function historique(CibleRelance $cible, int $cibleId): array;
}
