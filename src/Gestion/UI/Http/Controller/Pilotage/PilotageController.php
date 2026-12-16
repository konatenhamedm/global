<?php

namespace App\Gestion\UI\Http\Controller\Pilotage;

use App\Gestion\UI\Http\GestionController;
use App\Gestion\Application\Equipe\GererEquipe;
use App\Gestion\Application\Query\ConsultationAnalyse;
use App\Gestion\Application\Query\ConsultationFinance;
use App\Gestion\Application\Query\ConsultationParc;
use App\Gestion\Application\Query\ConsultationSuivi;
use App\Gestion\Application\Query\TableauDeBord;
use App\Gestion\UI\Http\Payload;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Tableau de bord, alertes, ventes, rentabilité : la vue d'ensemble pour la direction commerciale et l'opération. */
#[Route('/api/gestion')]
#[IsGranted('ROLE_STAFF')]
final class PilotageController extends GestionController
{
    public function __construct(
        private readonly TableauDeBord $tableau,
        private readonly ConsultationParc $parc,
        private readonly ConsultationFinance $finance,
        private readonly ConsultationSuivi $suivi,
    )
    {
    }

    #[Route('/me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $u = $this->utilisateur();
        $role = $this->isGranted('ROLE_DIRECTION') ? 'ROLE_DIRECTION' : ($this->isGranted('ROLE_COMMERCIAL') ? 'ROLE_COMMERCIAL' : 'ROLE_OPERATION');

        return $this->json(['id' => $u->id, 'email' => $u->email, 'nom' => $u->nom, 'role' => $role, 'roleLibelle' => GererEquipe::ROLES[$role]]);
    }

    #[Route('/dashboard', methods: ['GET'])]
    public function dashboard(Request $r): JsonResponse
    {
        $d = ($this->tableau)($this->jour($r));
        if (!$this->isGranted('ROLE_DIRECTION')) {
            unset($d['margeMois'], $d['tauxMargeMois']);
        }

        return $this->json($d);
    }

    /** Analyse d'activité sur une période : ?debut=&fin=&reseau=&clientId= (réservé à l'équipe commerciale : montants). */
    #[IsGranted('ROLE_COMMERCIAL')]
    #[Route('/dashboard/analyse', methods: ['GET'])]
    public function analyse(Request $r, ConsultationAnalyse $analyse): JsonResponse
    {
        $fin = $this->jour($r, 'fin');
        $debut = $r->query->get('debut') ? $this->jour($r, 'debut') : $fin->modify('first day of january this year');

        return $this->json($analyse->analyser($debut, $fin, $r->query->get('reseau') ?: null, $r->query->getInt('clientId') ?: null));
    }

    #[Route('/occupation', methods: ['GET'])]
    public function occupation(Request $r): JsonResponse
    {
        return $this->json($this->parc->occupation($this->jour($r)));
    }

    #[Route('/occupation/calendrier', methods: ['GET'])]
    public function calendrier(Request $r): JsonResponse
    {
        $debut = new \DateTimeImmutable($r->query->get('debut') ?: 'first day of this month');
        $fin = new \DateTimeImmutable($r->query->get('fin') ?: $debut->modify('+2 months')->format('Y-m-t'));
        if ($fin < $debut || $debut->diff($fin)->days > 400) {
            return $this->json(['detail' => 'Période invalide (13 mois maximum).', 'code' => 'PERIODE_INVALIDE'], 422);
        }

        return $this->json($this->parc->periodesOccupation($debut, $fin));
    }

    #[Route('/alertes', methods: ['GET'])]
    public function alertes(Request $r): JsonResponse
    {
        $alertes = $this->suivi->alertes(new \DateTimeImmutable('now'), max(1, $r->query->getInt('delai', 7)));
        if (!$this->isGranted('ROLE_COMMERCIAL')) { // l'opération ne voit que ses alertes (retraits)
            $alertes = array_values(array_filter($alertes, fn ($a) => in_array($a['type'], ['RETRAIT', 'RAPPORT_POSE'], true)));
        }

        return $this->json($alertes);
    }

    #[IsGranted('ROLE_COMMERCIAL')]
    #[Route('/ventes', methods: ['GET'])]
    public function ventes(Request $r): JsonResponse
    {
        return $this->json($this->finance->ventes($r->query->getInt('annee', (int) date('Y')), $r->query->getInt('clientId') ?: null));
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/rentabilite', methods: ['GET'])]
    public function rentabilite(Request $r): JsonResponse
    {
        $mois = (string) $r->query->get('mois', date('Y-m'));
        Payload::parseDate($mois.'-01', 'mois');

        return $this->json($this->finance->rentabilite($mois, $r->query->get('reseau') ?: null));
    }

    #[Route('/clients', methods: ['GET'])]
    public function clients(Request $r): JsonResponse
    {
        return $this->json($this->parc->clients($r->query->get('q') ?: null, $r->query->getInt('limite', 30)));
    }

    #[Route('/planning-poses', methods: ['GET'])]
    public function planning(Request $r): JsonResponse
    {
        $du = $this->jour($r, 'du');
        $au = $r->query->get('au') ? Payload::parseDate((string) $r->query->get('au'), 'au') : $du->modify('+30 days');

        return $this->json($this->suivi->planningPoses($du, $au));
    }
}
