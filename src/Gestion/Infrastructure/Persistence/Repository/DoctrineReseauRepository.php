<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Model\FichePanneau;
use App\Gestion\Domain\Model\Reseau;
use App\Gestion\Domain\Repository\ReseauRepository;

final class DoctrineReseauRepository extends DoctrineBase implements ReseauRepository
{
    protected function classe(): string { return Reseau::class; }
    protected function libelle(): string { return 'Réseau'; }

    public function save(object $e): void { parent::save($e); }

    public function remove(Reseau $r): void
    {
        $this->em->remove($r);
        $this->em->flush();
    }

    public function get(int $id): Reseau
    {
        return parent::get($id);
    }

    public function findByCode(string $code): ?Reseau
    {
        return $this->em->getRepository(Reseau::class)->findOneBy(['code' => $code]);
    }

    public function all(): array
    {
        return $this->em->getRepository(Reseau::class)->findBy([], ['ordre' => 'ASC', 'libelle' => 'ASC']);
    }

    public function nombrePanneaux(string $code): int
    {
        return $this->em->getRepository(FichePanneau::class)->count(['reseau' => $code]);
    }
}
