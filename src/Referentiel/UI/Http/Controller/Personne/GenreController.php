<?php

namespace App\Referentiel\UI\Http\Controller\Personne;

use App\Entity\Genre;
use App\Referentiel\UI\Http\Controller\AbstractReferentielController;
use OpenApi\Attributes as OA;
use Symfony\Component\Routing\Attribute\Route;

/** Donnée de référence « Genre » — CRUD hérité de {@see AbstractReferentielController}. */
#[Route('/api/genre')]
#[OA\Tag(name: 'genre')]
final class GenreController extends AbstractReferentielController
{
    protected function entite(): string
    {
        return Genre::class;
    }
}
