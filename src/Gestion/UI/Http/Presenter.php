<?php

namespace App\Gestion\UI\Http;

use App\Gestion\Domain\Model\CommandeImpression;
use App\Gestion\Domain\Model\ContratLigne;
use App\Gestion\Domain\Model\ContratLocation;
use App\Gestion\Domain\Model\PhotoPose;
use App\Gestion\Domain\Model\PropositionCommerciale;
use App\Gestion\Domain\Model\RapportPose;
use App\Gestion\Domain\Model\Relance;

/** Transforme les agrégats du domaine en JSON d'API (camelCase). */
final class Presenter
{
    private static function d(?\DateTimeInterface $d, string $f = 'Y-m-d'): ?string
    {
        return $d?->format($f);
    }

    public static function contrat(ContratLocation $c, bool $detail = false): array
    {
        $base = [
            'id' => $c->id(), 'numero' => $c->numero(), 'clientId' => $c->clientId(), 'clientNom' => $c->clientNom(), 'clientContact' => $c->clientContact(),
            'marque' => $c->marque(), 'commercialNom' => $c->commercialNom(), 'statut' => $c->statut()->value, 'statutPaiement' => $c->statutPaiement()->value,
            'dateDebut' => self::d($c->dateDebut()), 'dateFin' => self::d($c->dateFin()), 'nbPanneaux' => $c->lignes()->count(),
            'remisePct' => $c->remisePct(), 'loyerMensuelHt' => $c->loyerMensuelHt(), 'montantLocationBrutHt' => $c->montantLocationBrutHt(), 'montantRemise' => $c->montantRemise(),
            'montantTaxesEnSus' => $c->montantTaxesEnSus(), 'montantTotalHt' => $c->montantTotalHt(), 'montantTotalTtc' => $c->montantTotalTtc(), 'montantPaye' => $c->montantPaye(),
            'soldeDu' => $c->montantTotalTtc() - $c->montantPaye(),
            'createdAt' => self::d($c->createdAt(), 'c'), 'envoyeLe' => self::d($c->envoyeLe(), 'c'), 'signeLe' => self::d($c->signeLe(), 'c'),
        ];
        if ($detail) {
            $base += ['termesPaiement' => $c->termesPaiement(), 'conditionsVente' => $c->conditionsVente(), 'lignes' => array_map(self::ligne(...), $c->lignes()->toArray()),
                'paiements' => array_map(self::paiement(...), $c->paiements()->toArray())];
        }

        return $base;
    }

    public static function paiement(\App\Gestion\Domain\Model\PaiementContrat $p): array
    {
        return ['id' => $p->id(), 'montant' => $p->montant(), 'datePaiement' => self::d($p->datePaiement()), 'mode' => $p->mode()->value, 'modeLibelle' => $p->mode()->libelle(),
            'reference' => $p->reference(), 'note' => $p->note(), 'enregistrePar' => $p->enregistrePar(), 'createdAt' => self::d($p->createdAt(), 'c')];
    }

    public static function ligne(ContratLigne $l): array
    {
        return ['id' => $l->id(), 'panneauId' => $l->panneauId(), 'reference' => $l->reference(), 'emplacement' => $l->emplacement(), 'format' => $l->format(), 'eclairage' => $l->eclairage(),
            'dateDebut' => self::d($l->dateDebut()), 'dateFin' => self::d($l->dateFin()), 'loyerMensuelHt' => $l->loyerMensuelHt(), 'taxeOdpMensuelle' => $l->taxeOdpMensuelle(),
            'taxeTmMensuelle' => $l->taxeTmMensuelle(), 'taxesEnSus' => $l->taxesEnSus(), 'montantLocationHt' => $l->montantLocationHt(), 'nombreDeMois' => round($l->periode()->nombreDeMois(), 2)];
    }

    public static function impression(CommandeImpression $c, bool $detail = false): array
    {
        $base = [
            'id' => $c->id(), 'numero' => $c->numero(), 'clientId' => $c->clientId(), 'clientNom' => $c->clientNom(), 'clientContact' => $c->clientContact(),
            'panneauId' => $c->panneauId(), 'panneauReference' => $c->panneauReference(), 'montantImpressionHt' => $c->montantImpressionHt(), 'montantPoseHt' => $c->montantPoseHt(),
            'coutProductionHt' => $c->coutProductionHt(), 'montantTtc' => $c->montantTtc(), 'montantPaye' => $c->montantPaye(), 'statutPaiement' => $c->statutPaiement()->value,
            'statutPose' => $c->statutPose()->value, 'format' => $c->format(), 'largeurM' => $c->largeurM(), 'hauteurM' => $c->hauteurM(),
            'datePosePrevue' => self::d($c->datePosePrevue()), 'dateRetraitPrevue' => self::d($c->dateRetraitPrevue()), 'datePoseReelle' => self::d($c->datePoseReelle()), 'dateRetraitReel' => self::d($c->dateRetraitReel()),
            'photosCompletes' => $c->photosCompletes(), 'nbPhotos' => $c->photos()->count(), 'rapportId' => $c->rapport()?->id(), 'rentabilite' => $c->rentabilite(), 'createdAt' => self::d($c->createdAt(), 'c'),
        ];
        if ($detail) {
            $base += ['caracteristiquesBache' => $c->caracteristiquesBache(), 'conditionsVente' => $c->conditionsVente(), 'contratId' => $c->contratId(),
                'photos' => array_map(self::photo(...), $c->photos()->toArray())];
        }

        return $base;
    }

    public static function photo(PhotoPose $p): array
    {
        return ['id' => $p->id(), 'type' => $p->type()->value, 'nomOriginal' => $p->nomOriginal(), 'createdAt' => self::d($p->createdAt(), 'c')];
    }

    public static function rapport(RapportPose $r, bool $detail = false): array
    {
        $etat = $r->valideLe() ? 'VALIDE' : ($r->envoyeLe() ? 'ATTENTE_VALIDATION' : 'A_ENVOYER');
        $base = ['id' => $r->id(), 'numero' => $r->numero(), 'clientId' => $r->clientId(), 'clientNom' => $r->clientNom(), 'nbPanneaux' => $r->commandes()->count(), 'etat' => $etat,
            'createdAt' => self::d($r->createdAt(), 'c'), 'envoyeLe' => self::d($r->envoyeLe(), 'c'), 'envoyeA' => $r->envoyeA(), 'valideLe' => self::d($r->valideLe(), 'c'),
            'validationNote' => $r->validationNote(), 'validationPreuve' => $r->validationPreuve() !== null];
        if ($detail) {
            $base['poses'] = array_map(fn (CommandeImpression $c) => self::impression($c), $r->commandes()->toArray());
        }

        return $base;
    }

    public static function proposition(PropositionCommerciale $p): array
    {
        return ['id' => $p->id(), 'reference' => $p->reference(), 'clientId' => $p->clientId(), 'clientNom' => $p->clientNom(), 'objet' => $p->objet(), 'montantEstimeHt' => $p->montantEstimeHt(),
            'probabilite' => $p->probabilite(), 'ventePotentielle' => $p->ventePotentielle(), 'envoyeLe' => self::d($p->envoyeLe()), 'commercialNom' => $p->commercialNom(), 'commentaire' => $p->commentaire(),
            'statut' => $p->statut()->value, 'createdAt' => self::d($p->createdAt(), 'c'), 'deciseLe' => self::d($p->deciseLe(), 'c')];
    }

    public static function relance(Relance $r): array
    {
        return ['id' => $r->id(), 'cible' => $r->cible()->value, 'cibleId' => $r->cibleId(), 'canal' => $r->canal()->value, 'note' => $r->note(), 'auteurNom' => $r->auteurNom(), 'date' => self::d($r->date(), 'c')];
    }
}
