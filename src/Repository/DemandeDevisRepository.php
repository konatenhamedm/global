<?php

namespace App\Repository;

use App\Entity\Client;
use App\Entity\DemandeDevis;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DemandeDevis>
 */
class DemandeDevisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DemandeDevis::class);
    }

    public function add(DemandeDevis $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(DemandeDevis $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function countRecentByIp(string $ip, \DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->andWhere('d.ip = :ip')
            ->andWhere('d.createdAt >= :since')
            ->setParameter('ip', $ip)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @param string[] $emails
     * @return DemandeDevis[]
     */
    public function findForClient(?Client $client, array $emails): array
    {
        $normalizedEmails = array_values(array_unique(array_filter(array_map(
            static fn (?string $e) => $e !== null ? mb_strtolower(trim($e)) : '',
            $emails
        ))));

        if ($client === null && empty($normalizedEmails)) {
            return [];
        }

        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.lignes', 'l')->addSelect('l')
            ->leftJoin('l.panneau', 'p')->addSelect('p')
            ->leftJoin('l.face', 'f')->addSelect('f')
            ->orderBy('d.createdAt', 'DESC')
            ->addOrderBy('d.id', 'DESC');

        if ($client !== null && !empty($normalizedEmails)) {
            $qb->andWhere('d.client = :client OR LOWER(d.email) IN (:emails)')
                ->setParameter('client', $client)
                ->setParameter('emails', $normalizedEmails);
        } elseif ($client !== null) {
            $qb->andWhere('d.client = :client')
                ->setParameter('client', $client);
        } else {
            $qb->andWhere('LOWER(d.email) IN (:emails)')
                ->setParameter('emails', $normalizedEmails);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return DemandeDevis[]
     */
    public function findFilteredForAdmin(
        ?string $etat = null,
        ?string $q = null,
        ?\DateTimeImmutable $du = null,
        ?\DateTimeImmutable $au = null
    ): array {
        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.lignes', 'l')->addSelect('l')
            ->leftJoin('l.panneau', 'p')->addSelect('p')
            ->leftJoin('l.face', 'f')->addSelect('f')
            ->leftJoin('d.client', 'c')->addSelect('c')
            ->leftJoin('d.commande', 'cmd')->addSelect('cmd')
            ->orderBy('d.createdAt', 'DESC')
            ->addOrderBy('d.id', 'DESC');

        if ($etat !== null && $etat !== '') {
            $qb->andWhere('d.etat = :etat')
                ->setParameter('etat', strtoupper(trim($etat)));
        }

        if ($q !== null && trim($q) !== '') {
            $needle = '%' . mb_strtolower(trim($q)) . '%';
            $qb->andWhere(
                'LOWER(d.numero) LIKE :q
                OR LOWER(d.nom) LIKE :q
                OR LOWER(d.prenom) LIKE :q
                OR LOWER(d.email) LIKE :q
                OR LOWER(COALESCE(d.entreprise, \'\')) LIKE :q
                OR LOWER(d.telephone) LIKE :q'
            )->setParameter('q', $needle);
        }

        if ($du !== null) {
            $qb->andWhere('d.createdAt >= :du')
                ->setParameter('du', $du->setTime(0, 0, 0));
        }

        if ($au !== null) {
            $qb->andWhere('d.createdAt <= :au')
                ->setParameter('au', $au->setTime(23, 59, 59));
        }

        return $qb->getQuery()->getResult();
    }

    public function attachOrphanDemandsToClient(string $email, Client $client): int
    {
        $normalized = mb_strtolower(trim($email));
        if ($normalized === '') {
            return 0;
        }

        $orphans = $this->createQueryBuilder('d')
            ->andWhere('d.client IS NULL')
            ->andWhere('LOWER(d.email) = :email')
            ->setParameter('email', $normalized)
            ->getQuery()
            ->getResult();

        foreach ($orphans as $demande) {
            $demande->setClient($client);
        }

        return count($orphans);
    }
}
