<?php

namespace App\Gestion\Domain\Repository;

interface ParametreRepository
{
    /** @return array<string,?string> */
    public function tous(): array;

    public function definir(string $cle, ?string $valeur): void;
}
