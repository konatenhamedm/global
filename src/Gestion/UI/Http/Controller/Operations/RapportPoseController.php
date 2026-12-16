<?php

namespace App\Gestion\UI\Http\Controller\Operations;

use App\Gestion\UI\Http\GestionController;
use App\Gestion\Application\Port\FileStorage;
use App\Gestion\Application\Port\GenerateurDocuments;
use App\Gestion\Application\RapportPose\GererRapportsPose;
use App\Gestion\Domain\Enum\CanalRelance;
use App\Gestion\Domain\Enum\CibleRelance;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Exception\NotFoundException;
use App\Gestion\Domain\Model\Relance;
use App\Gestion\Domain\Repository\RapportPoseRepository;
use App\Gestion\Domain\Repository\RelanceRepository;
use App\Gestion\UI\Http\Presenter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/gestion/rapports-pose')]
#[IsGranted('ROLE_STAFF')]
final class RapportPoseController extends GestionController
{
    public function __construct(private readonly GererRapportsPose $rapports, private readonly RapportPoseRepository $repo, private readonly RelanceRepository $relances)
    {
    }

    #[Route('', methods: ['GET'])]
    public function lister(Request $r): JsonResponse
    {
        [$page, $taille] = $this->pagination($r);
        $f = array_filter(['q' => $r->query->get('q'), 'etat' => $r->query->get('etat'), 'clientId' => $r->query->getInt('clientId') ?: null]);

        return $this->page($this->repo->rechercher($f, $page, $taille), fn ($x) => Presenter::rapport($x));
    }

    #[IsGranted('ROLE_OPERATION')]
    #[Route('', methods: ['POST'])]
    public function creer(Request $r): JsonResponse
    {
        $ids = array_map('intval', $this->payload($r)->liste('commandeIds'));

        return $this->json(Presenter::rapport($this->rapports->creer($ids), true), 201);
    }

    #[Route('/{id<\d+>}', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        return $this->json(Presenter::rapport($this->rapports->obtenir($id), true));
    }

    #[Route('/{id<\d+>}/envoyer', methods: ['POST'])]
    public function envoyer(int $id, Request $r): JsonResponse
    {
        return $this->json(Presenter::rapport($this->rapports->marquerEnvoye($id, $this->payload($r)->texte('destinataire', true)), true));
    }

    #[Route('/{id<\d+>}/validation', methods: ['POST'])]
    public function validation(int $id, Request $r): JsonResponse
    {
        $f = $r->files->get('preuve');
        $note = $r->request->get('note');
        if ($f !== null && (!$f instanceof \Symfony\Component\HttpFoundation\File\UploadedFile || !$f->isValid())) {
            throw new DomainException('Pièce justificative invalide.', 'fichier_invalide');
        }

        return $this->json(Presenter::rapport($this->rapports->enregistrerValidation($id, is_string($note) && $note !== '' ? $note : null, $f?->getPathname(), $f?->getClientOriginalName()), true));
    }

    #[Route('/{id<\d+>}/preuve', methods: ['GET'])]
    public function preuve(int $id, FileStorage $storage): BinaryFileResponse
    {
        $chemin = $this->rapports->obtenir($id)->validationPreuve() ?? throw NotFoundException::of('Preuve de validation', $id);

        return new BinaryFileResponse($storage->cheminAbsolu($chemin));
    }

    #[Route('/{id<\d+>}/relances', methods: ['POST'])]
    public function relancer(int $id, Request $r): JsonResponse
    {
        $this->rapports->obtenir($id);
        $p = $this->payload($r);
        $canal = CanalRelance::tryFrom((string) $p->texte('canal', true)) ?? throw new DomainException('Canal de relance inconnu.', 'validation');
        $rel = new Relance(CibleRelance::RAPPORT_POSE, $id, $canal, $p->texte('note'), $this->utilisateur()->nom);
        $this->relances->save($rel);

        return $this->json(Presenter::relance($rel), 201);
    }

    #[Route('/{id<\d+>}/ppt', methods: ['GET'])]
    public function ppt(int $id, GenerateurDocuments $docs): Response
    {
        $rap = $this->rapports->obtenir($id);

        return $this->fichier($docs->rapportPosePpt($rap), 'Rapport-de-pose-'.$rap->numero().'.pptx');
    }
}
