<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Model\FichePanneau;
use App\Gestion\Domain\Repository\FichePanneauRepository;

final class DoctrineFichePanneauRepository extends DoctrineBase implements FichePanneauRepository
{
    protected function classe(): string { return FichePanneau::class; }
    protected function libelle(): string { return 'Fiche panneau'; }
    public function save(object $e): void { parent::save($e); }

    public function findByPanneauId(int $panneauId): ?FichePanneau
    {
        return $this->em->getRepository(FichePanneau::class)->findOneBy(['panneauId' => $panneauId]);
    }
}
