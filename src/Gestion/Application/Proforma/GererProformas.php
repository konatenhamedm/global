<?php

namespace App\Gestion\Application\Proforma;

use App\Gestion\Application\Port\Utilisateur;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Model\Proforma;
use App\Gestion\Domain\Repository\ProformaRepository;

/** Enregistrement, relecture et modification des proformas. Le total est recalculé côté serveur à chaque enregistrement. */
final class GererProformas
{
    public function __construct(private readonly ProformaRepository $repo, private readonly CalculerProforma $calculer)
    {
    }

    /** @param array<string,mixed> $saisie */
    public function creer(array $saisie, Utilisateur $auteur): Proforma
    {
        [$type, $client, $total] = $this->valider($saisie);
        $numero = $this->repo->prochainNumero(new \DateTimeImmutable());
        $saisie['reference'] = trim((string) ($saisie['reference'] ?? '')) ?: $numero;
        $p = new Proforma($numero, $type, $client['id'], $client['nom'], $saisie, $total, $auteur->nom);
        $this->repo->save($p);

        return $p;
    }

    /** @param array<string,mixed> $saisie */
    public function modifier(int $id, array $saisie): Proforma
    {
        $p = $this->obtenir($id);
        [$type, $client, $total] = $this->valider($saisie);
        $saisie['reference'] = trim((string) ($saisie['reference'] ?? '')) ?: $p->numero();
        $p->modifier($type, $client['id'], $client['nom'], $saisie, $total);
        $this->repo->save($p);

        return $p;
    }

    public function obtenir(int $id): Proforma
    {
        return $this->repo->get($id);
    }

    public function supprimer(int $id): void
    {
        $this->repo->supprimer($this->obtenir($id));
    }

    /** @param array<string,mixed> $f @return array{items:list<Proforma>, count:int} */
    public function lister(array $f, int $page, int $taille): array
    {
        return $this->repo->rechercher($f, $page, $taille);
    }

    /** Données complètes (avec montants calculés) prêtes pour les générateurs PDF / Excel. @return array<string,mixed> */
    public function calculees(Proforma $p): array
    {
        return ($this->calculer)($p->donnees());
    }

    /** @param array<string,mixed> $s @return array{string, array{id:?int, nom:string}, int} */
    private function valider(array $s): array
    {
        $nom = trim((string) ($s['client'] ?? ''));
        if ($nom === '') {
            throw new DomainException('Le client est obligatoire.', 'validation');
        }
        $calcule = ($this->calculer)($s);

        return [(string) ($s['type'] ?? 'LOCATION_IMPRESSION'), ['id' => ($s['clientId'] ?? null) ? (int) $s['clientId'] : null, 'nom' => $nom], (int) ($calcule['totalGeneralTtc'] ?? 0)];
    }
}
