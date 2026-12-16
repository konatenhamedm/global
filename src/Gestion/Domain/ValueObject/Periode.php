<?php

namespace App\Gestion\Domain\ValueObject;

use App\Gestion\Domain\Exception\DomainException;

/** Période de location, bornes incluses (ex. du 15/04 au 14/05 = 1 mois). */
final readonly class Periode
{
    public \DateTimeImmutable $debut;
    public \DateTimeImmutable $fin;

    public function __construct(\DateTimeInterface $debut, \DateTimeInterface $fin)
    {
        $this->debut = \DateTimeImmutable::createFromInterface($debut)->setTime(0, 0);
        $this->fin = \DateTimeImmutable::createFromInterface($fin)->setTime(0, 0);
        if ($this->fin < $this->debut) {
            throw new DomainException('La date de fin précède la date de début.', 'periode_invalide');
        }
    }

    /**
     * Mois entiers + prorata (jours restants / 30) — ex. 15/04→14/05 = 1,0 ; 01/01→31/12 = 12,0 ; 01/01→15/01 = 0,5.
     */
    public function nombreDeMois(): float
    {
        $finExclusive = $this->fin->modify('+1 day');
        $mois = 0;
        while ($this->debut->modify(sprintf('+%d months', $mois + 1)) <= $finExclusive) {
            ++$mois;
        }
        $reste = (int) $this->debut->modify(sprintf('+%d months', $mois))->diff($finExclusive)->days;

        return $mois + min($reste, 30) / 30;
    }

    public function contient(\DateTimeInterface $jour): bool
    {
        $j = \DateTimeImmutable::createFromInterface($jour)->setTime(0, 0);

        return $j >= $this->debut && $j <= $this->fin;
    }

    public function chevauche(self $autre): bool
    {
        return $this->debut <= $autre->fin && $autre->debut <= $this->fin;
    }
}
