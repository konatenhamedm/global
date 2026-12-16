<?php

namespace App\Gestion\UI\Http\Controller\Commercial;

use App\Gestion\UI\Http\GestionController;
use App\Gestion\Application\Proposition\GererPropositions;
use App\Gestion\Domain\Enum\CanalRelance;
use App\Gestion\Domain\Enum\CibleRelance;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Repository\PropositionRepository;
use App\Gestion\Domain\Repository\RelanceRepository;
use App\Gestion\UI\Http\Presenter;
use App\Gestion\Application\Query\ConsultationFinance;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/gestion/propositions')]
#[IsGranted('ROLE_COMMERCIAL')]
final class PropositionController extends GestionController
{
    public function __construct(private readonly GererPropositions $propositions, private readonly PropositionRepository $repo, private readonly RelanceRepository $relances)
    {
    }

    #[Route('', methods: ['GET'])]
    public function lister(Request $r): JsonResponse
    {
        [$page, $taille] = $this->pagination($r);
        $f = array_filter(['q' => $r->query->get('q'), 'statut' => $r->query->get('statut'), 'clientId' => $r->query->getInt('clientId') ?: null]);

        return $this->page($this->repo->rechercher($f, $page, $taille), fn ($p) => Presenter::proposition($p));
    }

    #[Route('/previsions', methods: ['GET'])]
    public function previsions(ConsultationFinance $q): JsonResponse
    {
        return $this->json($q->previsions()['prevision']);
    }

    #[Route('', methods: ['POST'])]
    public function creer(Request $r): JsonResponse
    {
        $p = $this->payload($r);
        $x = $this->propositions->creer($p->entier('clientId', true), $p->texte('objet', true), $p->entier('montantEstimeHt', true), $p->entier('probabilite', false, 50),
            $p->date('envoyeLe') ?? new \DateTimeImmutable('today'), $p->texte('commentaire'), $this->utilisateur());

        return $this->json(Presenter::proposition($x), 201);
    }

    #[Route('/{id<\d+>}/accepter', methods: ['POST'])]
    public function accepter(int $id): JsonResponse
    {
        return $this->json(Presenter::proposition($this->propositions->accepter($id)));
    }

    #[Route('/{id<\d+>}/refuser', methods: ['POST'])]
    public function refuser(int $id): JsonResponse
    {
        return $this->json(Presenter::proposition($this->propositions->refuser($id)));
    }

    #[Route('/{id<\d+>}/relances', methods: ['GET'])]
    public function historique(int $id): JsonResponse
    {
        $this->repo->get($id);

        return $this->json(array_map(Presenter::relance(...), $this->relances->historique(CibleRelance::PROPOSITION, $id)));
    }

    #[Route('/{id<\d+>}/relances', methods: ['POST'])]
    public function relancer(int $id, Request $r): JsonResponse
    {
        $p = $this->payload($r);
        $canal = CanalRelance::tryFrom((string) $p->texte('canal', true)) ?? throw new DomainException('Canal de relance inconnu.', 'validation');

        return $this->json(Presenter::relance($this->propositions->relancer($id, $canal, $p->texte('note'), $this->utilisateur())), 201);
    }
}
