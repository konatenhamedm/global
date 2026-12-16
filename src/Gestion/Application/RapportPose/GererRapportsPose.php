<?php

namespace App\Gestion\Application\RapportPose;

use App\Gestion\Application\Port\FileStorage;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Model\RapportPose;
use App\Gestion\Domain\Repository\CommandeImpressionRepository;
use App\Gestion\Domain\Repository\RapportPoseRepository;

final class GererRapportsPose
{
    public function __construct(
        private readonly RapportPoseRepository $rapports,
        private readonly CommandeImpressionRepository $commandes,
        private readonly FileStorage $storage,
    ) {
    }

    /** @param list<int> $commandeIds poses d'un même client */
    public function creer(array $commandeIds): RapportPose
    {
        if ($commandeIds === []) {
            throw new DomainException('Sélectionnez au moins une pose.', 'rapport_vide');
        }
        $liste = array_map(fn (int $id) => $this->commandes->get($id), array_values(array_unique($commandeIds)));
        $premier = $liste[0];
        $rapport = new RapportPose($this->rapports->prochainNumero(new \DateTimeImmutable()), $premier->clientId(), $premier->clientNom());
        foreach ($liste as $c) {
            $rapport->ajouterCommande($c);
        }
        $this->rapports->save($rapport);
        foreach ($liste as $c) {
            $this->commandes->save($c);
        }

        return $rapport;
    }

    public function marquerEnvoye(int $id, string $destinataire): RapportPose
    {
        $r = $this->rapports->get($id);
        $r->marquerEnvoye($destinataire);
        $this->rapports->save($r);

        return $r;
    }

    public function enregistrerValidation(int $id, ?string $note, ?string $cheminTemporairePreuve = null, ?string $nomPreuve = null): RapportPose
    {
        $r = $this->rapports->get($id);
        $preuve = $cheminTemporairePreuve ? $this->storage->stocker('gestion/validations/'.$id, $cheminTemporairePreuve, $nomPreuve ?? 'preuve') : null;
        $r->enregistrerValidation($note, $preuve);
        $this->rapports->save($r);

        return $r;
    }

    public function obtenir(int $id): RapportPose
    {
        return $this->rapports->get($id);
    }
}
