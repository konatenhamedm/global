<?php

namespace App\Referentiel\UI\Http\Controller\Personne;

use App\Entity\Fonction;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Fonction » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/fonction')]
#[OA\Tag(name: 'fonction')]
final class FonctionController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Fonction::class;
    }
}
