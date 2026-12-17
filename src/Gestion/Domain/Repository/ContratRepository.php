<?php

namespace App\Gestion\Domain\Repository;

use App\Gestion\Domain\Model\ContratLocation;

interface ContratRepository
{
    public function save(ContratLocation $e): void;

    /** @throws \App\Gestion\Domain\Exception\NotFoundException */
    public function get(int $id): ContratLocation;

    /** Prochain numéro lisible : GIVC-AAAA-NNNN. */
    public function prochainNumero(\DateTimeImmutable $now): string;

    /** @param array{q?:string,statut?:string,statutPaiement?:string,clientId?:int} $filtres @return array{items:list<ContratLocation>, count:int} */
    public function rechercher(array $filtres, int $page, int $taille): array;

    /** Contrats facturables (hors annulés et brouillons) : base du suivi des encaissements. @return list<ContratLocation> */
    public function facturables(): array;

    /** Derniers encaissements, tous contrats confondus. @return list<\App\Gestion\Domain\Model\PaiementContrat> */
    public function derniersPaiements(int $limite): array;
}
