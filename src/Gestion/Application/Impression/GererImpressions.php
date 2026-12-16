<?php

namespace App\Gestion\Application\Impression;

use App\Gestion\Application\Port\ClientCatalogue;
use App\Gestion\Application\Port\FileStorage;
use App\Gestion\Application\Port\PanneauCatalogue;
use App\Gestion\Domain\Enum\TypePhoto;
use App\Gestion\Domain\Exception\NotFoundException;
use App\Gestion\Domain\Model\CommandeImpression;
use App\Gestion\Domain\Repository\CommandeImpressionRepository;

/** Cas d'usage : commande d'impression et suivi de pose par le département opération. */
final class GererImpressions
{
    public function __construct(
        private readonly CommandeImpressionRepository $commandes,
        private readonly PanneauCatalogue $panneaux,
        private readonly ClientCatalogue $clients,
        private readonly FileStorage $storage,
    ) {
    }

    public function commander(CommanderImpressionCommande $c): CommandeImpression
    {
        $client = $this->clients->trouver($c->clientId) ?? throw NotFoundException::of('Client', $c->clientId);
        $panneau = $this->panneaux->trouver($c->panneauId) ?? throw NotFoundException::of('Panneau', $c->panneauId);
        $cmd = new CommandeImpression(
            $this->commandes->prochainNumero(new \DateTimeImmutable()),
            $client->id, $client->nom, $client->contact ?? $client->email,
            $panneau->id, $panneau->reference,
            $c->montantImpressionHt, $c->montantPoseHt, $c->format ?? $panneau->format, $c->largeurM, $c->hauteurM,
            $c->caracteristiquesBache, $c->conditionsVente, $c->coutProductionHt, $c->contratId,
        );
        $this->commandes->save($cmd);

        return $cmd;
    }

    public function planifier(int $id, \DateTimeImmutable $pose, \DateTimeImmutable $retrait): CommandeImpression
    {
        $c = $this->commandes->get($id);
        $c->planifier($pose, $retrait);
        $this->commandes->save($c);

        return $c;
    }

    public function marquerPosee(int $id, ?\DateTimeImmutable $le): CommandeImpression
    {
        $c = $this->commandes->get($id);
        $c->marquerPosee($le);
        $this->commandes->save($c);

        return $c;
    }

    public function marquerRetiree(int $id, ?\DateTimeImmutable $le): CommandeImpression
    {
        $c = $this->commandes->get($id);
        $c->marquerRetiree($le);
        $this->commandes->save($c);

        return $c;
    }

    public function enregistrerPaiement(int $id, int $montant): CommandeImpression
    {
        $c = $this->commandes->get($id);
        $c->enregistrerPaiement($montant);
        $this->commandes->save($c);

        return $c;
    }

    public function ajouterPhoto(int $id, TypePhoto $type, string $cheminTemporaire, string $nomOriginal): CommandeImpression
    {
        $c = $this->commandes->get($id);
        $chemin = $this->storage->stocker('gestion/poses/'.$id, $cheminTemporaire, $nomOriginal);
        $c->ajouterPhoto($type, $chemin, $nomOriginal);
        $this->commandes->save($c);

        return $c;
    }

    public function obtenir(int $id): CommandeImpression
    {
        return $this->commandes->get($id);
    }
}
