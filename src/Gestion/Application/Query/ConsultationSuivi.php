<?php

namespace App\Gestion\Application\Query;

/** Lecture du suivi opérationnel : relances à faire, planning des poses, compteurs d'activité. */
interface ConsultationSuivi
{
    /** @return list<array<string,mixed>> */
    public function alertes(\DateTimeImmutable $maintenant, int $delaiRelanceJours): array;

    /** @return list<array<string,mixed>> */
    public function planningPoses(\DateTimeImmutable $du, \DateTimeImmutable $au): array;

    /** @return array{contratsEnAttente:int, contratsImpayes:int, propositionsEnAttente:int, posesAPlanifier:int, rapportsEnAttente:int} */
    public function compteurs(): array;
}
