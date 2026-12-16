<?php

namespace App\Gestion\UI\Http\Controller\Parametrage;

use App\Gestion\Application\Societe\GererSociete;
use App\Gestion\UI\Http\GestionController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Identité de la société et signature apposées sur les documents (proformas, contrats, rapports). */
#[Route('/api/gestion/parametrage/societe')]
final class SocieteController extends GestionController
{
    public function __construct(private readonly GererSociete $societe)
    {
    }

    private function vue(array $p): array
    {
        unset($p['signatureAbsolue']);

        return $p;
    }

    #[Route('', methods: ['GET'])]
    public function lire(): JsonResponse
    {
        return $this->json($this->vue($this->societe->profil()));
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('', methods: ['PUT'])]
    public function modifier(Request $r): JsonResponse
    {
        return $this->json($this->vue($this->societe->enregistrer($r->toArray())));
    }

    #[Route('/signature', methods: ['GET'])]
    public function signature(): Response
    {
        $rep = new BinaryFileResponse($this->societe->profil()['signatureAbsolue']);
        $rep->headers->set('Cache-Control', 'no-store');

        return $rep;
    }

    /** Envoi d'une image (fichier) ou d'une signature dessinée à l'écran (data URL PNG dans « image »). */
    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/signature', methods: ['POST'])]
    public function definirSignature(Request $r): JsonResponse
    {
        $data = $r->request->get('image');
        if (is_string($data) && preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $data, $m)) {
            $tmp = tempnam(sys_get_temp_dir(), 'sig').'.png';
            file_put_contents($tmp, base64_decode($m[1], true));
            $profil = $this->societe->definirSignature($tmp, 'signature.png');
            @unlink($tmp);
        } else {
            $f = $this->televerse($r, 'fichier');
            $profil = $this->societe->definirSignature($f->getPathname(), $f->getClientOriginalName());
        }

        return $this->json($this->vue($profil), 201);
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/signature', methods: ['DELETE'])]
    public function retirerSignature(): JsonResponse
    {
        return $this->json($this->vue($this->societe->retirerSignature()));
    }
}
