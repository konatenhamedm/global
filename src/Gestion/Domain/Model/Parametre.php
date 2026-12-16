<?php

namespace App\Gestion\Domain\Model;

/** Paramètre d'application (clé / valeur) : identité de la société, signataire, chemin de la signature… */
class Parametre
{
    public function __construct(private string $cle, private ?string $valeur)
    {
    }

    public function cle(): string
    {
        return $this->cle;
    }

    public function valeur(): ?string
    {
        return $this->valeur;
    }

    public function changer(?string $valeur): void
    {
        $this->valeur = $valeur;
    }
}
