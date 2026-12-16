<?php

namespace App\Gestion\Infrastructure\Persistence\Repository;

use App\Gestion\Domain\Model\Parametre;
use App\Gestion\Domain\Repository\ParametreRepository;

final class DoctrineParametreRepository extends DoctrineBase implements ParametreRepository
{
    protected function classe(): string { return Parametre::class; }
    protected function libelle(): string { return 'Paramètre'; }

    public function tous(): array
    {
        $out = [];
        foreach ($this->em->getRepository(Parametre::class)->findAll() as $p) {
            $out[$p->cle()] = $p->valeur();
        }

        return $out;
    }

    public function definir(string $cle, ?string $valeur): void
    {
        $p = $this->em->find(Parametre::class, $cle);
        if ($p === null) {
            $this->em->persist(new Parametre($cle, $valeur));
        } else {
            $p->changer($valeur);
        }
        $this->em->flush();
    }
}
