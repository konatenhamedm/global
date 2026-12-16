<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Enum\StatutContrat;
use App\Gestion\Domain\Enum\StatutPaiement;
use App\Gestion\Domain\Model\ContratLocation;
use App\Gestion\Domain\Repository\ContratRepository;

final class DoctrineContratRepository extends DoctrineBase implements ContratRepository
{
    protected function classe(): string { return ContratLocation::class; }
    protected function libelle(): string { return 'Contrat'; }
    public function save(object $e): void { parent::save($e); }
    public function get(int $id): ContratLocation { return parent::get($id); }
    public function prochainNumero(\DateTimeImmutable $now): string { return parent::numeroSuivant('numero', 'GIVC', $now); }

    public function rechercher(array $filtres, int $page, int $taille): array
    {
        $qb = $this->em->createQueryBuilder()->select('e')->from(ContratLocation::class, 'e')->orderBy('e.id', 'DESC');
        if (!empty($filtres['q'])) {
            $qb->andWhere('LOWER(e.numero) LIKE LOWER(:q) OR LOWER(e.clientNom) LIKE LOWER(:q) OR LOWER(e.marque) LIKE LOWER(:q)')->setParameter('q', '%'.$filtres['q'].'%');
        }
        if (!empty($filtres['statut'])) {
            $qb->andWhere('e.statut = :st')->setParameter('st', StatutContrat::from($filtres['statut']));
        }
        if (!empty($filtres['statutPaiement'])) {
            $qb->andWhere('e.statutPaiement = :sp')->setParameter('sp', StatutPaiement::from($filtres['statutPaiement']));
        }
        if (!empty($filtres['clientId'])) {
            $qb->andWhere('e.clientId = :c')->setParameter('c', (int) $filtres['clientId']);
        }

        return $this->paginer($qb, $page, $taille);
    }
}
