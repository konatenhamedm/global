<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Taille;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Taille » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/taille')]
#[OA\Tag(name: 'taille')]
final class TailleController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Taille::class;
    }

    protected function champs(): array
    {
        return ['dimension', 'code'];
    }
}
