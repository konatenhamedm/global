<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Model\Proforma;
use App\Gestion\Domain\Repository\ProformaRepository;

final class DoctrineProformaRepository extends DoctrineBase implements ProformaRepository
{
    protected function classe(): string { return Proforma::class; }
    protected function libelle(): string { return 'Proforma'; }

    public function save(object $e): void { parent::save($e); }
    public function get(int $id): Proforma { return parent::get($id); }

    public function prochainNumero(\DateTimeImmutable $now): string { return parent::numeroSuivant('numero', 'PF', $now); }

    public function supprimer(Proforma $proforma): void
    {
        $this->em->remove($proforma);
        $this->em->flush();
    }

    public function rechercher(array $filtres, int $page, int $taille): array
    {
        $qb = $this->em->createQueryBuilder()->select('e')->from(Proforma::class, 'e')->orderBy('e.id', 'DESC');
        if (!empty($filtres['q'])) {
            $qb->andWhere('LOWER(e.numero) LIKE LOWER(:q) OR LOWER(e.clientNom) LIKE LOWER(:q)')->setParameter('q', '%'.$filtres['q'].'%');
        }
        if (!empty($filtres['type'])) {
            $qb->andWhere('e.type = :t')->setParameter('t', $filtres['type']);
        }
        if (!empty($filtres['clientId'])) {
            $qb->andWhere('e.clientId = :c')->setParameter('c', $filtres['clientId']);
        }

        return $this->paginer($qb, $page, $taille);
    }
}
