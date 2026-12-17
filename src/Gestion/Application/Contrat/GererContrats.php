<?php

namespace App\Gestion\Application\Contrat;

use App\Gestion\Application\Port\ClientCatalogue;
use App\Gestion\Application\Port\PanneauCatalogue;
use App\Gestion\Application\Port\Utilisateur;
use App\Gestion\Domain\Enum\CanalRelance;
use App\Gestion\Domain\Enum\CibleRelance;
use App\Gestion\Domain\Enum\ModePaiement;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Exception\NotFoundException;
use App\Gestion\Domain\Model\ContratLigne;
use App\Gestion\Domain\Model\ContratLocation;
use App\Gestion\Domain\Model\Relance;
use App\Gestion\Domain\Repository\ContratRepository;
use App\Gestion\Domain\Repository\FichePanneauRepository;
use App\Gestion\Domain\Repository\RelanceRepository;

/** Cas d'usage : cycle de vie d'un contrat de location (saisie → envoi → signature, paiements, relances). */
final class GererContrats
{
    public function __construct(
        private readonly ContratRepository $contrats,
        private readonly PanneauCatalogue $panneaux,
        private readonly ClientCatalogue $clients,
        private readonly FichePanneauRepository $fiches,
        private readonly RelanceRepository $relances,
    ) {
    }

    public function creer(CreerContratCommande $cmd, Utilisateur $par): ContratLocation
    {
        $client = $this->clients->trouver($cmd->clientId) ?? throw NotFoundException::of('Client', $cmd->clientId);
        if ($cmd->lignes === []) {
            throw new DomainException('Un contrat comporte au moins un panneau.', 'contrat_vide');
        }
        $contrat = new ContratLocation(
            $this->contrats->prochainNumero(new \DateTimeImmutable()),
            $client->id, $client->nom, $client->contact ?? $client->email,
            $cmd->marque, $par->nom, $cmd->termesPaiement, $cmd->conditionsVente, $cmd->remisePct,
        );
        foreach ($cmd->lignes as $l) {
            $p = $this->panneaux->trouver($l->panneauId) ?? throw NotFoundException::of('Panneau', $l->panneauId);
            $fiche = $this->fiches->findByPanneauId($p->id);
            // Le loyer par défaut est le tarif de la fiche de gestion, sinon celui du catalogue public.
            $loyer = $l->loyerMensuelHt ?? ($fiche?->tarifMensuelHt() ?: $p->tarifMensuel) ?? throw new DomainException(sprintf('Aucun tarif pour le panneau %s : saisissez le loyer mensuel.', $p->reference), 'tarif_manquant');
            $odp = $l->taxeOdpMensuelle ?? $fiche?->taxeOdpMensuelle() ?? 0;
            $tm = $l->taxeTmMensuelle ?? ($fiche ? $fiche->coutsMensuels()['taxeMunicipale'] : 0);
            $contrat->ajouterLigne(new ContratLigne($p->id, $p->reference, $p->emplacement, $p->format, $p->eclairage, $l->dateDebut, $l->dateFin, $loyer, $odp, $tm, $l->taxesEnSus));
        }
        $this->contrats->save($contrat);

        return $contrat;
    }

    public function envoyer(int $id): ContratLocation
    {
        $c = $this->contrats->get($id);
        $c->envoyer();
        $this->contrats->save($c);

        return $c;
    }

    public function signer(int $id): ContratLocation
    {
        $c = $this->contrats->get($id);
        $c->marquerSigne();
        $this->contrats->save($c);

        return $c;
    }

    public function annuler(int $id): ContratLocation
    {
        $c = $this->contrats->get($id);
        $c->annuler();
        $this->contrats->save($c);

        return $c;
    }

    public function enregistrerPaiement(int $id, int $montant, ?\DateTimeInterface $date = null, ModePaiement $mode = ModePaiement::VIREMENT, ?string $reference = null, ?string $note = null, ?string $par = null): ContratLocation
    {
        $c = $this->contrats->get($id);
        $c->enregistrerPaiement($montant, $date, $mode, $reference, $note, $par);
        $this->contrats->save($c);

        return $c;
    }

    public function annulerPaiement(int $id, int $paiementId): ContratLocation
    {
        $c = $this->contrats->get($id);
        $c->annulerPaiement($paiementId);
        $this->contrats->save($c);

        return $c;
    }

    public function relancer(int $id, CanalRelance $canal, ?string $note, Utilisateur $par): Relance
    {
        $this->contrats->get($id);
        $r = new Relance(CibleRelance::CONTRAT, $id, $canal, $note, $par->nom);
        $this->relances->save($r);

        return $r;
    }

    public function obtenir(int $id): ContratLocation
    {
        return $this->contrats->get($id);
    }
}
