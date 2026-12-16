<?php

namespace App\Gestion\Application\Proposition;

use App\Gestion\Application\Port\ClientCatalogue;
use App\Gestion\Application\Port\Utilisateur;
use App\Gestion\Domain\Enum\CanalRelance;
use App\Gestion\Domain\Enum\CibleRelance;
use App\Gestion\Domain\Exception\NotFoundException;
use App\Gestion\Domain\Model\PropositionCommerciale;
use App\Gestion\Domain\Model\Relance;
use App\Gestion\Domain\Repository\PropositionRepository;
use App\Gestion\Domain\Repository\RelanceRepository;

final class GererPropositions
{
    public function __construct(
        private readonly PropositionRepository $propositions,
        private readonly ClientCatalogue $clients,
        private readonly RelanceRepository $relances,
    ) {
    }

    public function creer(int $clientId, string $objet, int $montantEstimeHt, int $probabilite, \DateTimeImmutable $envoyeLe, ?string $commentaire, Utilisateur $par): PropositionCommerciale
    {
        $client = $this->clients->trouver($clientId) ?? throw NotFoundException::of('Client', $clientId);
        $p = new PropositionCommerciale($this->propositions->prochaineReference(new \DateTimeImmutable()), $client->id, $client->nom, $objet, $montantEstimeHt, $probabilite, $envoyeLe, $par->nom, $commentaire);
        $this->propositions->save($p);

        return $p;
    }

    public function accepter(int $id): PropositionCommerciale
    {
        $p = $this->propositions->get($id);
        $p->accepter();
        $this->propositions->save($p);

        return $p;
    }

    public function refuser(int $id): PropositionCommerciale
    {
        $p = $this->propositions->get($id);
        $p->refuser();
        $this->propositions->save($p);

        return $p;
    }

    public function relancer(int $id, CanalRelance $canal, ?string $note, Utilisateur $par): Relance
    {
        $this->propositions->get($id);
        $r = new Relance(CibleRelance::PROPOSITION, $id, $canal, $note, $par->nom);
        $this->relances->save($r);

        return $r;
    }
}
