<?php

namespace App\Gestion\UI\Http\Controller\Operations;

use App\Gestion\UI\Http\GestionController;
use App\Gestion\Application\Impression\CommanderImpressionCommande;
use App\Gestion\Application\Impression\GererImpressions;
use App\Gestion\Application\Port\FileStorage;
use App\Gestion\Domain\Enum\TypePhoto;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Exception\NotFoundException;
use App\Gestion\Domain\Repository\CommandeImpressionRepository;
use App\Gestion\UI\Http\Presenter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/gestion/impressions')]
#[IsGranted('ROLE_STAFF')]
final class ImpressionController extends GestionController
{
    public function __construct(private readonly GererImpressions $impressions, private readonly CommandeImpressionRepository $repo)
    {
    }

    #[Route('', methods: ['GET'])]
    public function lister(Request $r): JsonResponse
    {
        [$page, $taille] = $this->pagination($r);
        $f = array_filter(['q' => $r->query->get('q'), 'statutPose' => $r->query->get('statutPose'), 'statutPaiement' => $r->query->get('statutPaiement'), 'clientId' => $r->query->getInt('clientId') ?: null]);

        return $this->page($this->repo->rechercher($f, $page, $taille), fn ($c) => Presenter::impression($c));
    }

    #[IsGranted('ROLE_COMMERCIAL')]
    #[Route('', methods: ['POST'])]
    public function commander(Request $r): JsonResponse
    {
        $p = $this->payload($r);
        $c = $this->impressions->commander(new CommanderImpressionCommande(
            $p->entier('clientId', true), $p->entier('panneauId', true), $p->entier('montantImpressionHt', true), $p->entier('montantPoseHt', false, 0),
            $p->texte('format'), $p->decimal('largeurM'), $p->decimal('hauteurM'), $p->texte('caracteristiquesBache'), $p->texte('conditionsVente'),
            $p->entier('coutProductionHt', false, 0), $p->entier('contratId'),
        ));

        return $this->json(Presenter::impression($c, true), 201);
    }

    #[Route('/{id<\d+>}', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        return $this->json(Presenter::impression($this->impressions->obtenir($id), true));
    }

    #[IsGranted('ROLE_OPERATION')]
    #[Route('/{id<\d+>}/planifier', methods: ['POST'])]
    public function planifier(int $id, Request $r): JsonResponse
    {
        $p = $this->payload($r);

        return $this->json(Presenter::impression($this->impressions->planifier($id, $p->date('datePosePrevue', true), $p->date('dateRetraitPrevue', true)), true));
    }

    #[IsGranted('ROLE_OPERATION')]
    #[Route('/{id<\d+>}/posee', methods: ['POST'])]
    public function posee(int $id, Request $r): JsonResponse
    {
        return $this->json(Presenter::impression($this->impressions->marquerPosee($id, $this->payload($r)->date('date')), true));
    }

    #[IsGranted('ROLE_OPERATION')]
    #[Route('/{id<\d+>}/retiree', methods: ['POST'])]
    public function retiree(int $id, Request $r): JsonResponse
    {
        return $this->json(Presenter::impression($this->impressions->marquerRetiree($id, $this->payload($r)->date('date')), true));
    }

    #[IsGranted('ROLE_COMMERCIAL')]
    #[Route('/{id<\d+>}/paiements', methods: ['POST'])]
    public function paiement(int $id, Request $r): JsonResponse
    {
        return $this->json(Presenter::impression($this->impressions->enregistrerPaiement($id, $this->payload($r)->entier('montant', true)), true));
    }

    #[IsGranted('ROLE_OPERATION')]
    #[Route('/{id<\d+>}/photos', methods: ['POST'])]
    public function photo(int $id, Request $r): JsonResponse
    {
        $type = TypePhoto::tryFrom((string) $r->request->get('type')) ?? throw new DomainException('Type de photo inconnu (PRES, MI_CHEMIN, LOIN).', 'validation');
        $f = $this->televerse($r, 'fichier');
        if (!str_starts_with((string) $f->getMimeType(), 'image/')) {
            throw new DomainException('La photo de pose doit être une image.', 'fichier_invalide');
        }

        return $this->json(Presenter::impression($this->impressions->ajouterPhoto($id, $type, $f->getPathname(), $f->getClientOriginalName()), true), 201);
    }

    #[Route('/{id<\d+>}/photos/{photoId<\d+>}', methods: ['GET'])]
    public function voirPhoto(int $id, int $photoId, FileStorage $storage): BinaryFileResponse
    {
        foreach ($this->impressions->obtenir($id)->photos() as $p) {
            if ($p->id() === $photoId) {
                return new BinaryFileResponse($storage->cheminAbsolu($p->chemin()));
            }
        }
        throw NotFoundException::of('Photo', $photoId);
    }
}
