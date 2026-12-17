<?php

namespace App\Gestion\UI\Http\Controller\Commercial;

use App\Gestion\UI\Http\GestionController;
use App\Gestion\Application\Contrat\CreerContratCommande;
use App\Gestion\Application\Contrat\GererContrats;
use App\Gestion\Application\Contrat\LigneContratCommande;
use App\Gestion\Application\Port\GenerateurDocuments;
use App\Gestion\Application\Query\ConsultationParc;
use App\Gestion\Application\Societe\GererSociete;
use App\Gestion\Domain\Enum\CanalRelance;
use App\Gestion\Domain\Enum\ModePaiement;
use App\Gestion\Domain\Enum\CibleRelance;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Repository\ContratRepository;
use App\Gestion\Domain\Repository\RelanceRepository;
use App\Gestion\UI\Http\Payload;
use App\Gestion\UI\Http\Presenter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/gestion/contrats')]
#[IsGranted('ROLE_COMMERCIAL')]
final class ContratController extends GestionController
{
    public function __construct(private readonly GererContrats $contrats, private readonly ContratRepository $repo, private readonly RelanceRepository $relances)
    {
    }

    #[Route('', methods: ['GET'])]
    public function lister(Request $r): JsonResponse
    {
        [$page, $taille] = $this->pagination($r);
        $f = array_filter([
            'q' => $r->query->get('q'), 'statut' => $r->query->get('statut'), 'statutPaiement' => $r->query->get('statutPaiement'), 'clientId' => $r->query->getInt('clientId') ?: null,
        ]);

        return $this->page($this->repo->rechercher($f, $page, $taille), fn ($c) => Presenter::contrat($c));
    }

    #[Route('', methods: ['POST'])]
    public function creer(Request $r): JsonResponse
    {
        $p = $this->payload($r);
        $lignes = array_map(function ($l) {
            $l = new Payload(is_array($l) ? $l : []);

            return new LigneContratCommande($l->entier('panneauId', true), $l->date('dateDebut', true), $l->date('dateFin', true),
                $l->entier('loyerMensuelHt'), $l->entier('taxeOdpMensuelle'), $l->entier('taxeTmMensuelle'), $l->booleen('taxesEnSus'));
        }, $p->liste('lignes'));
        $c = $this->contrats->creer(new CreerContratCommande($p->entier('clientId', true), $p->texte('marque'), $p->texte('termesPaiement'), $p->texte('conditionsVente'), $p->decimal('remisePct', false, 0.0), $lignes), $this->utilisateur());

        return $this->json(Presenter::contrat($c, true), 201);
    }

    #[Route('/{id<\d+>}', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        return $this->json(Presenter::contrat($this->contrats->obtenir($id), true));
    }

    #[Route('/{id<\d+>}/envoyer', methods: ['POST'])]
    public function envoyer(int $id): JsonResponse
    {
        return $this->json(Presenter::contrat($this->contrats->envoyer($id), true));
    }

    #[Route('/{id<\d+>}/signer', methods: ['POST'])]
    public function signer(int $id): JsonResponse
    {
        return $this->json(Presenter::contrat($this->contrats->signer($id), true));
    }

    #[Route('/{id<\d+>}/annuler', methods: ['POST'])]
    public function annuler(int $id): JsonResponse
    {
        return $this->json(Presenter::contrat($this->contrats->annuler($id), true));
    }

    #[Route('/{id<\d+>}/paiements', methods: ['GET'])]
    public function paiements(int $id): JsonResponse
    {
        return $this->json(array_map(Presenter::paiement(...), $this->contrats->obtenir($id)->paiements()->toArray()));
    }

    /** Encaisse un paiement TTC : { montant, datePaiement?, mode?, reference?, note? }. */
    #[Route('/{id<\d+>}/paiements', methods: ['POST'])]
    public function paiement(int $id, Request $r): JsonResponse
    {
        $p = $this->payload($r);
        $mode = ModePaiement::tryFrom((string) ($p->texte('mode') ?? 'VIREMENT')) ?? throw new DomainException('Mode de paiement inconnu.', 'validation');
        $c = $this->contrats->enregistrerPaiement($id, $p->entier('montant', true), $p->date('datePaiement'), $mode, $p->texte('reference'), $p->texte('note'), $this->utilisateur()->nom);

        return $this->json(Presenter::contrat($c, true), 201);
    }

    #[Route('/{id<\d+>}/paiements/{paiementId<\d+>}', methods: ['DELETE'])]
    public function annulerPaiement(int $id, int $paiementId): JsonResponse
    {
        return $this->json(Presenter::contrat($this->contrats->annulerPaiement($id, $paiementId), true));
    }

    #[Route('/{id<\d+>}/relances', methods: ['GET'])]
    public function historique(int $id): JsonResponse
    {
        $this->contrats->obtenir($id);

        return $this->json(array_map(Presenter::relance(...), $this->relances->historique(CibleRelance::CONTRAT, $id)));
    }

    #[Route('/{id<\d+>}/relances', methods: ['POST'])]
    public function relancer(int $id, Request $r): JsonResponse
    {
        $p = $this->payload($r);
        $canal = CanalRelance::tryFrom((string) $p->texte('canal', true)) ?? throw new DomainException('Canal de relance inconnu.', 'validation');

        return $this->json(Presenter::relance($this->contrats->relancer($id, $canal, $p->texte('note'), $this->utilisateur())), 201);
    }

    /** Document du contrat : ?format=word|pdf|excel (défaut word) & ?signature=1 pour apposer la signature de la société. */
    #[Route('/{id<\d+>}/document', methods: ['GET'])]
    public function document(int $id, Request $r, GenerateurDocuments $docs, GererSociete $societe, ConsultationParc $parc): Response
    {
        $c = $this->contrats->obtenir($id);
        $client = $parc->clients(null, 1, $c->clientId())[0] ?? [];
        $profil = $societe->profil();
        $signer = $r->query->getBoolean('signature');
        $base = 'Contrat-'.$c->numero();

        return match (strtolower((string) $r->query->get('format', 'word'))) {
            'pdf' => $this->fichier($docs->contratPdf($c, $client, $profil, $signer), $base.'.pdf'),
            'excel', 'xlsx' => $this->fichier($docs->contratExcel($c, $client, $profil, $signer), $base.'.xlsx'),
            default => $this->fichier($docs->contratWord($c, $client, $profil, $signer), $base.'.docx'),
        };
    }
}
