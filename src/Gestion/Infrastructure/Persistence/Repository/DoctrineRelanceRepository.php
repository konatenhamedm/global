<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Enum\CibleRelance;
use App\Gestion\Domain\Model\Relance;
use App\Gestion\Domain\Repository\RelanceRepository;

final class DoctrineRelanceRepository extends DoctrineBase implements RelanceRepository
{
    protected function classe(): string { return Relance::class; }
    protected function libelle(): string { return 'Relance'; }
    public function save(object $e): void { parent::save($e); }

    public function historique(CibleRelance $cible, int $cibleId): array
    {
        return $this->em->getRepository(Relance::class)->findBy(['cible' => $cible, 'cibleId' => $cibleId], ['id' => 'DESC']);
    }
}
