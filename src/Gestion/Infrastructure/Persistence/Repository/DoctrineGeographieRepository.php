<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Exception\NotFoundException;
use App\Gestion\Domain\Model\Pays;
use App\Gestion\Domain\Model\Reseau;
use App\Gestion\Domain\Model\Ville;
use App\Gestion\Domain\Repository\GeographieRepository;

final class DoctrineGeographieRepository extends DoctrineBase implements GeographieRepository
{
    protected function classe(): string { return Pays::class; }
    protected function libelle(): string { return 'Pays'; }

    public function savePays(Pays $p): void { $this->save($p); }

    public function removePays(Pays $p): void { $this->supprimer($p); }

    public function getPays(int $id): Pays { return $this->em->find(Pays::class, $id) ?? throw NotFoundException::of('Pays', $id); }

    public function findPaysByCode(string $code): ?Pays { return $this->em->getRepository(Pays::class)->findOneBy(['code' => strtoupper($code)]); }

    public function allPays(): array { return $this->em->getRepository(Pays::class)->findBy([], ['nom' => 'ASC']); }

    public function saveVille(Ville $v): void { $this->save($v); }

    public function removeVille(Ville $v): void { $this->supprimer($v); }

    public function getVille(int $id): Ville { return $this->em->find(Ville::class, $id) ?? throw NotFoundException::of('Ville', $id); }

    public function villes(?int $paysId = null): array
    {
        return $this->em->getRepository(Ville::class)->findBy($paysId ? ['paysId' => $paysId] : [], ['nom' => 'ASC']);
    }

    public function villeExiste(int $paysId, string $nom, ?int $sauf = null): bool
    {
        foreach ($this->em->getRepository(Ville::class)->findBy(['paysId' => $paysId]) as $v) {
            if (mb_strtolower($v->nom()) === mb_strtolower(trim($nom)) && $v->id() !== $sauf) {
                return true;
            }
        }

        return false;
    }

    public function nombreVilles(int $paysId): int { return $this->em->getRepository(Ville::class)->count(['paysId' => $paysId]); }

    public function nombreReseaux(int $paysId): int { return $this->em->getRepository(Reseau::class)->count(['paysId' => $paysId]); }

    private function supprimer(object $e): void
    {
        $this->em->remove($e);
        $this->em->flush();
    }
}
