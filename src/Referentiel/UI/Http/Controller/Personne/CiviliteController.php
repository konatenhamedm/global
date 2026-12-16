<?php

namespace App\Referentiel\UI\Http\Controller\Personne;

use App\Entity\Civilite;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Civilité » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/civilite')]
#[OA\Tag(name: 'civilite')]
final class CiviliteController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Civilite::class;
    }
}
