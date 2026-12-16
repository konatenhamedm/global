<?php

namespace App\Gestion\UI\Http\Controller\Parametrage;

use App\Gestion\Application\Parametrage\GererGeographie;
use App\Gestion\Domain\Model\Pays;
use App\Gestion\Domain\Model\Ville;
use App\Gestion\UI\Http\GestionController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Pays et villes : lecture pour tout le personnel, écriture réservée à la direction. */
#[Route('/api/gestion/parametrage')]
#[IsGranted('ROLE_STAFF')]
final class GeographieController extends GestionController
{
    public function __construct(private readonly GererGeographie $geo)
    {
    }

    #[Route('/pays', methods: ['GET'])]
    public function pays(): JsonResponse
    {
        return $this->json(array_map($this->vuePays(...), $this->geo->pays()));
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/pays', methods: ['POST'])]
    public function creerPays(Request $r): JsonResponse
    {
        $p = $this->payload($r);

        return $this->json($this->vuePays($this->geo->creerPays((string) $p->texte('code', true), (string) $p->texte('nom', true))), 201);
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/pays/{id<\d+>}', methods: ['PUT'])]
    public function modifierPays(int $id, Request $r): JsonResponse
    {
        $p = $this->payload($r);

        return $this->json($this->vuePays($this->geo->modifierPays($id, (string) $p->texte('code', true), (string) $p->texte('nom', true))));
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/pays/{id<\d+>}', methods: ['DELETE'])]
    public function supprimerPays(int $id): JsonResponse
    {
        $this->geo->supprimerPays($id);

        return $this->json(null, 204);
    }

    #[Route('/villes', methods: ['GET'])]
    public function villes(Request $r): JsonResponse
    {
        return $this->json(array_map($this->vueVille(...), $this->geo->villes($r->query->getInt('paysId') ?: null)));
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/villes', methods: ['POST'])]
    public function creerVille(Request $r): JsonResponse
    {
        $p = $this->payload($r);

        return $this->json($this->vueVille($this->geo->creerVille((int) $p->entier('paysId', true), (string) $p->texte('nom', true))), 201);
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/villes/{id<\d+>}', methods: ['PUT'])]
    public function modifierVille(int $id, Request $r): JsonResponse
    {
        $p = $this->payload($r);

        return $this->json($this->vueVille($this->geo->modifierVille($id, (int) $p->entier('paysId', true), (string) $p->texte('nom', true))));
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/villes/{id<\d+>}', methods: ['DELETE'])]
    public function supprimerVille(int $id): JsonResponse
    {
        $this->geo->supprimerVille($id);

        return $this->json(null, 204);
    }

    private function vuePays(Pays $p): array
    {
        return ['id' => $p->id(), 'code' => $p->code(), 'nom' => $p->nom(), 'nombreVilles' => $this->geo->nombreVilles((int) $p->id())];
    }

    private function vueVille(Ville $v): array
    {
        return ['id' => $v->id(), 'paysId' => $v->paysId(), 'nom' => $v->nom()];
    }
}
