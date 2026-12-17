<?php

namespace App\Gestion\UI\Http\Controller\Commercial;

use App\Gestion\Domain\Enum\StatutContrat;
use App\Gestion\Domain\Model\ContratLocation;
use App\Gestion\Domain\Repository\ContratRepository;
use App\Gestion\UI\Http\GestionController;
use App\Gestion\UI\Http\Presenter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Suivi des encaissements : une « facture » = un contrat de location non annulé (montant TTC, payé, solde).
 * Un contrat signé dont le solde reste dû plus de DELAI_RETARD_JOURS jours après la signature est en retard.
 */
#[Route('/api/gestion/encaissements')]
#[IsGranted('ROLE_COMMERCIAL')]
final class EncaissementController extends GestionController
{
    private const DELAI_RETARD_JOURS = 30;

    public function __construct(private readonly ContratRepository $repo)
    {
    }

    #[Route('', methods: ['GET'])]
    public function synthese(): JsonResponse
    {
        $limite = new \DateTimeImmutable(sprintf('-%d days', self::DELAI_RETARD_JOURS));
        $factures = [];
        $t = ['facture' => 0, 'encaisse' => 0, 'reste' => 0, 'nbImpayes' => 0, 'nbEnRetard' => 0, 'montantEnRetard' => 0, 'nbSoldees' => 0];
        foreach ($this->repo->facturables() as $c) {
            /** @var ContratLocation $c */
            $solde = $c->montantTotalTtc() - $c->montantPaye();
            $retard = $c->statut() === StatutContrat::SIGNE && $solde > 0 && $c->signeLe() !== null && $c->signeLe() < $limite;
            $factures[] = Presenter::contrat($c) + ['enRetard' => $retard, 'dernierPaiement' => ($d = $c->paiements()->last()) ? $d->datePaiement()->format('Y-m-d') : null];
            $t['facture'] += $c->montantTotalTtc();
            $t['encaisse'] += $c->montantPaye();
            $t['reste'] += $solde;
            $solde > 0 ? ++$t['nbImpayes'] : ++$t['nbSoldees'];
            if ($retard) {
                ++$t['nbEnRetard'];
                $t['montantEnRetard'] += $solde;
            }
        }
        $t['tauxRecouvrement'] = $t['facture'] > 0 ? round($t['encaisse'] / $t['facture'] * 100, 1) : null;
        $derniers = array_map(fn ($p) => Presenter::paiement($p) + ['contratId' => $p->contrat()?->id(), 'contratNumero' => $p->contrat()?->numero(), 'clientNom' => $p->contrat()?->clientNom()], $this->repo->derniersPaiements(15));

        return $this->json(['delaiRetardJours' => self::DELAI_RETARD_JOURS, 'totaux' => $t, 'factures' => $factures, 'derniersPaiements' => $derniers]);
    }
}
