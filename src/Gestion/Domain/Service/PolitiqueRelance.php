<?php

namespace App\Gestion\Domain\Service;

/** Quand faut-il relancer un client ? Délai paramétrable, une relance repousse l'échéance. */
final class PolitiqueRelance
{
    public function __construct(private readonly int $delaiJours = 7)
    {
    }

    public function prochaineEcheance(\DateTimeImmutable $envoyeLe, ?\DateTimeImmutable $derniereRelance): \DateTimeImmutable
    {
        return ($derniereRelance ?? $envoyeLe)->modify(sprintf('+%d days', $this->delaiJours));
    }

    public function estARelancer(\DateTimeImmutable $maintenant, \DateTimeImmutable $envoyeLe, ?\DateTimeImmutable $derniereRelance): bool
    {
        return $this->prochaineEcheance($envoyeLe, $derniereRelance) <= $maintenant;
    }
}
