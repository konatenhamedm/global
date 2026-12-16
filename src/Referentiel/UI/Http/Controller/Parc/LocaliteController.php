<?php

namespace App\Referentiel\UI\Http\Controller\Parc;

use App\Entity\Localite;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Localité » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/localite')]
#[OA\Tag(name: 'localite')]
final class LocaliteController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Localite::class;
    }

    protected function champs(): array
    {
        return ['libelle'];
    }
}
