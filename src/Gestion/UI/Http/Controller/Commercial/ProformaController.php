<?php

namespace App\Gestion\UI\Http\Controller\Commercial;

use App\Gestion\UI\Http\GestionController;
use App\Gestion\Application\Port\GenerateurDocuments;
use App\Gestion\Application\Proforma\CalculerProforma;
use App\Gestion\Application\Proforma\GererProformas;
use App\Gestion\Domain\Model\Proforma;
use App\Gestion\Application\Societe\GererSociete;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/gestion/proformas')]
#[IsGranted('ROLE_COMMERCIAL')]
final class ProformaController extends GestionController
{
    public function __construct(private readonly CalculerProforma $calculer, private readonly GererSociete $societe, private readonly GererProformas $proformas)
    {
    }

    #[Route('/calculer', methods: ['POST'])]
    public function calculer(Request $r): JsonResponse
    {
        return $this->json(($this->calculer)($this->payload($r)->brut()));
    }

    #[Route('/excel', methods: ['POST'])]
    public function excel(Request $r, GenerateurDocuments $docs): Response
    {
        $p = ($this->calculer)($this->payload($r)->brut());

        return $this->fichier($docs->proformaExcel($p, $this->societe->profil(), (bool) ($p['signer'] ?? true)), 'Proforma-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($p['reference'] ?? 'brouillon')).'.xlsx');
    }

    #[Route('/pdf', methods: ['POST'])]
    public function pdf(Request $r, GenerateurDocuments $docs): Response
    {
        $p = ($this->calculer)($this->payload($r)->brut());

        return $this->fichier($docs->proformaPdf($p, $this->societe->profil(), (bool) ($p['signer'] ?? true)), 'Proforma-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($p['reference'] ?? 'brouillon')).'.pdf');
    }

    /** @return array<string,mixed> */
    private static function resume(Proforma $p): array
    {
        return ['id' => $p->id(), 'numero' => $p->numero(), 'type' => $p->type(), 'clientId' => $p->clientId(), 'clientNom' => $p->clientNom(), 'totalTtc' => $p->totalTtc(),
            'auteurNom' => $p->auteurNom(), 'creeLe' => $p->creeLe()->format('c'), 'modifieLe' => $p->modifieLe()->format('c')];
    }

    #[Route('', methods: ['GET'])]
    public function lister(Request $r): JsonResponse
    {
        [$page, $taille] = $this->pagination($r);
        $f = array_filter(['q' => $r->query->get('q'), 'type' => $r->query->get('type'), 'clientId' => $r->query->getInt('clientId') ?: null]);

        return $this->page($this->proformas->lister($f, $page, $taille), self::resume(...));
    }

    #[Route('', methods: ['POST'])]
    public function creer(Request $r): JsonResponse
    {
        $p = $this->proformas->creer($this->payload($r)->brut(), $this->utilisateur());

        return $this->json(self::resume($p) + ['donnees' => $p->donnees()], 201);
    }

    #[Route('/{id<\d+>}', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        $p = $this->proformas->obtenir($id);

        return $this->json(self::resume($p) + ['donnees' => $p->donnees()]);
    }

    #[Route('/{id<\d+>}', methods: ['PUT'])]
    public function modifier(int $id, Request $r): JsonResponse
    {
        $p = $this->proformas->modifier($id, $this->payload($r)->brut());

        return $this->json(self::resume($p) + ['donnees' => $p->donnees()]);
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/{id<\d+>}', methods: ['DELETE'])]
    public function supprimer(int $id): JsonResponse
    {
        $this->proformas->supprimer($id);

        return $this->json(null, 204);
    }

    /** Document d'une proforma enregistrée : ?signature=0 pour retirer la signature (par défaut, celle choisie à la saisie). */
    #[Route('/{id<\d+>}/pdf', methods: ['GET'])]
    public function pdfEnregistre(int $id, Request $r, GenerateurDocuments $docs): Response
    {
        $p = $this->proformas->obtenir($id);
        $d = $this->proformas->calculees($p);

        return $this->fichier($docs->proformaPdf($d, $this->societe->profil(), $this->signer($r, $d)), 'Proforma-'.$p->numero().'.pdf');
    }

    #[Route('/{id<\d+>}/excel', methods: ['GET'])]
    public function excelEnregistre(int $id, Request $r, GenerateurDocuments $docs): Response
    {
        $p = $this->proformas->obtenir($id);
        $d = $this->proformas->calculees($p);

        return $this->fichier($docs->proformaExcel($d, $this->societe->profil(), $this->signer($r, $d)), 'Proforma-'.$p->numero().'.xlsx');
    }

    /** @param array<string,mixed> $d */
    private function signer(Request $r, array $d): bool
    {
        return $r->query->has('signature') ? $r->query->getBoolean('signature') : (bool) ($d['signer'] ?? true);
    }
}
