<?php

namespace App\Gestion\Application\Query;

/** Lecture financière : rentabilité par panneau, ventes par client, prévisions commerciales. */
interface ConsultationFinance
{
    /** @return array{mois:string, lignes:list<array<string,mixed>>, totaux:array<string,mixed>} */
    public function rentabilite(string $mois, ?string $reseau): array;

    /** @return array{annee:int, clients:list<array<string,mixed>>, totauxMensuels:list<int>, total:int} */
    public function ventes(int $annee, ?int $clientId): array;

    /** @return array{prevision:array<string,mixed>} */
    public function previsions(): array;
}
