<?php

namespace App\Gestion\UI\Http\Controller\Commercial;

use App\Gestion\Application\Client\EnregistrerClient;
use App\Gestion\Application\Query\ConsultationParc;
use App\Gestion\UI\Http\GestionController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/gestion/clients')]
#[IsGranted('ROLE_COMMERCIAL')]
final class ClientController extends GestionController
{
    public function __construct(private readonly EnregistrerClient $enregistrer, private readonly ConsultationParc $parc)
    {
    }

    #[Route('', methods: ['POST'])]
    public function creer(Request $r): JsonResponse
    {
        $id = ($this->enregistrer)(null, $this->donnees($r));

        return $this->json($this->parc->clients(null, 1, $id)[0] ?? ['id' => $id], 201);
    }

    #[Route('/{id<\d+>}', methods: ['PUT'])]
    public function modifier(int $id, Request $r): JsonResponse
    {
        ($this->enregistrer)($id, $this->donnees($r));

        return $this->json($this->parc->clients(null, 1, $id)[0] ?? ['id' => $id]);
    }

    private function donnees(Request $r): array
    {
        $p = $this->payload($r);

        return ['entreprise' => (string) $p->texte('entreprise', true), 'contact' => $p->texte('contact'), 'email' => $p->texte('email'), 'telephone' => $p->texte('telephone'), 'adresse' => $p->texte('adresse')];
    }
}
