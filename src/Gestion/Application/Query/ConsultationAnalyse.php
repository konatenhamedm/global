<?php

namespace App\Gestion\Application\Query;

/** Lecture analytique du tableau de bord sur une période (séries, répartitions, classements). */
interface ConsultationAnalyse
{
    /** @return array<string,mixed> */
    public function analyser(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $reseau, ?int $clientId): array;
}
