<?php

namespace App\Gestion\UI\Http\Controller\Pilotage;

use App\Gestion\UI\Http\GestionController;
use App\Gestion\Application\Port\GenerateurDocuments;
use App\Gestion\Application\Query\ConsultationFinance;
use App\Gestion\Application\Query\ConsultationParc;
use App\Gestion\Domain\Repository\ReseauRepository;
use App\Gestion\Domain\Repository\ContratRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Exports PowerPoint et Excel (cahier des charges §2.3 et §4). */
#[Route('/api/gestion/exports')]
#[IsGranted('ROLE_STAFF')]
final class ExportController extends GestionController
{
    public function __construct(private readonly GenerateurDocuments $docs, private readonly ConsultationParc $parc, private readonly ConsultationFinance $finance, private readonly ReseauRepository $reseaux)
    {
    }

    /** Catalogue des faces libres : un PPT par réseau (Grands formats, 4x3, Aéroports) à envoyer aux clients. */
    #[Route('/panneaux-disponibles.pptx', methods: ['GET'])]
    public function panneauxDisponibles(Request $r): Response
    {
        $cat = $r->query->get('reseau') ?: null;
        $titre = $cat ? ($this->reseaux->findByCode($cat)?->libelle() ?? throw \App\Gestion\Domain\Exception\NotFoundException::of('Réseau', $cat)) : 'Tous réseaux';
        $lignes = $this->parc->panneauxDisponibles($this->jour($r), $cat);

        return $this->fichier($this->docs->panneauxDisponiblesPpt($titre, $lignes), 'Panneaux-disponibles-'.preg_replace('/[^A-Za-z0-9]+/', '-', $titre).'.pptx');
    }

    #[IsGranted('ROLE_COMMERCIAL')]
    #[Route('/contrats.xlsx', methods: ['GET'])]
    public function contrats(ContratRepository $repo): Response
    {
        $res = $repo->rechercher([], 1, 200);
        $rows = array_map(fn ($c) => [$c->numero(), $c->clientNom(), $c->marque(), $c->statut()->libelle(), $c->dateDebut()?->format('d/m/Y'), $c->dateFin()?->format('d/m/Y'),
            $c->lignes()->count(), $c->montantTotalHt(), $c->montantTotalTtc(), $c->montantPaye(), $c->statutPaiement()->libelle()], $res['items']);

        return $this->fichier($this->docs->tableauExcel('Contrats', ['N°', 'Client', 'Marque', 'Statut', 'Début', 'Fin', 'Faces', 'Total HT', 'Total TTC', 'Payé', 'Paiement'], $rows), 'Contrats.xlsx');
    }

    #[IsGranted('ROLE_COMMERCIAL')]
    #[Route('/ventes.xlsx', methods: ['GET'])]
    public function ventes(Request $r): Response
    {
        $v = $this->finance->ventes($r->query->getInt('annee', (int) date('Y')), $r->query->getInt('clientId') ?: null);
        $rows = array_map(fn ($c) => [$c['clientNom'], ...$c['mois'], $c['total']], $v['clients']);
        $rows[] = ['TOTAL', ...$v['totauxMensuels'], $v['total']];

        return $this->fichier($this->docs->tableauExcel('Ventes '.$v['annee'], ['Client', 'Janv', 'Févr', 'Mars', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc', 'Total HT'], $rows), 'Ventes-'.$v['annee'].'.xlsx');
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/rentabilite.xlsx', methods: ['GET'])]
    public function rentabilite(Request $r): Response
    {
        $mois = (string) $r->query->get('mois', date('Y-m'));
        $v = $this->finance->rentabilite($mois, $r->query->get('reseau') ?: null);
        $rows = array_map(fn ($l) => [$l['reference'], $l['commune'], $l['reseauLibelle'] ?? '—', $l['revenu'], $l['detailCouts']['loyerLandlord'], $l['detailCouts']['taxeOdp'], $l['detailCouts']['taxeMunicipale'],
            $l['detailCouts']['electricite'], $l['detailCouts']['taxeFonciere'], $l['couts'], $l['marge'], $l['taux']], $v['lignes']);

        return $this->fichier($this->docs->tableauExcel('Rentabilité '.$mois, ['Panneau', 'Commune', 'Réseau', 'Revenu HT', 'Loyer landlord', 'Taxe ODP', 'Taxe municipale', 'Électricité', 'Taxe foncière', 'Coûts', 'Marge', 'Taux %'], $rows), 'Rentabilite-'.$mois.'.xlsx');
    }
}
