<?php

namespace App\Gestion\Application\Query;

/** Lecture du parc de panneaux : état à une date, occupation par réseau, disponibilités, clients. */
interface ConsultationParc
{
    /** @return array{parReseau:list<array<string,mixed>>, total:array<string,mixed>} */
    public function occupation(\DateTimeImmutable $jour): array;

    /** @return array{count:int, results:list<array<string,mixed>>} */
    public function panneaux(?string $q, ?string $reseau, ?string $etat, \DateTimeImmutable $jour, int $page, int $taille): array;

    /** @return list<array<string,mixed>> panneaux libres à la date, avec photo (pour les PPT) */
    public function panneauxDisponibles(\DateTimeImmutable $jour, ?string $reseau): array;

    /** @return list<array<string,mixed>> */
    public function clients(?string $q, int $limite = 30, ?int $id = null): array;

    /** @return list<array{photo:string, legende:string}> photos d'un panneau (principale + faces), chemins relatifs à uploads/ */
    public function photos(int $panneauId): array;

    /** Périodes d'occupation (contrats signés ou en attente) qui chevauchent [debut, fin], avec le client. @return list<array<string,mixed>> */
    public function periodesOccupation(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array;
}
