<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Enum\StatutPose;
use App\Gestion\Domain\Enum\StatutPaiement;
use App\Gestion\Domain\Model\CommandeImpression;
use App\Gestion\Domain\Repository\CommandeImpressionRepository;

final class DoctrineCommandeImpressionRepository extends DoctrineBase implements CommandeImpressionRepository
{
    protected function classe(): string { return CommandeImpression::class; }
    protected function libelle(): string { return 'Commande d\'impression'; }
    public function save(object $e): void { parent::save($e); }
    public function get(int $id): CommandeImpression { return parent::get($id); }
    public function prochainNumero(\DateTimeImmutable $now): string { return parent::numeroSuivant('numero', 'IMP', $now); }

    public function rechercher(array $filtres, int $page, int $taille): array
    {
        $qb = $this->em->createQueryBuilder()->select('e')->from(CommandeImpression::class, 'e')->orderBy('e.id', 'DESC');
        if (!empty($filtres['q'])) {
            $qb->andWhere('LOWER(e.numero) LIKE LOWER(:q) OR LOWER(e.clientNom) LIKE LOWER(:q) OR LOWER(e.panneauReference) LIKE LOWER(:q)')->setParameter('q', '%'.$filtres['q'].'%');
        }
        if (!empty($filtres['statutPose'])) {
            $qb->andWhere('e.statutPose = :st')->setParameter('st', StatutPose::from($filtres['statutPose']));
        }
        if (!empty($filtres['statutPaiement'])) {
            $qb->andWhere('e.statutPaiement = :sp')->setParameter('sp', StatutPaiement::from($filtres['statutPaiement']));
        }
        foreach (['clientId' => 'clientId', 'panneauId' => 'panneauId'] as $k => $f) {
            if (!empty($filtres[$k])) {
                $qb->andWhere("e.$f = :$k")->setParameter($k, (int) $filtres[$k]);
            }
        }

        return $this->paginer($qb, $page, $taille);
    }
}
