<?php

namespace App\Gestion\Application\Parametrage;

use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Model\Pays;
use App\Gestion\Domain\Model\Ville;
use App\Gestion\Domain\Repository\GeographieRepository;

/** Paramétrage des pays et des villes. */
final class GererGeographie
{
    public function __construct(private readonly GeographieRepository $geo)
    {
    }

    /** @return list<Pays> */
    public function pays(): array
    {
        return $this->geo->allPays();
    }

    /** @return list<Ville> */
    public function villes(?int $paysId = null): array
    {
        return $this->geo->villes($paysId);
    }

    public function nombreVilles(int $paysId): int
    {
        return $this->geo->nombreVilles($paysId);
    }

    public function creerPays(string $code, string $nom): Pays
    {
        $p = new Pays($code, $nom);
        $this->codePaysLibre($p->code(), null);
        $this->geo->savePays($p);

        return $p;
    }

    public function modifierPays(int $id, string $code, string $nom): Pays
    {
        $p = $this->geo->getPays($id);
        $p->modifier($code, $nom);
        $this->codePaysLibre($p->code(), $id);
        $this->geo->savePays($p);

        return $p;
    }

    public function supprimerPays(int $id): void
    {
        $p = $this->geo->getPays($id);
        if ($this->geo->nombreVilles($id) > 0 || $this->geo->nombreReseaux($id) > 0) {
            throw new DomainException('Ce pays contient des villes ou des réseaux : supprimez-les d\'abord.', 'pays_utilise');
        }
        $this->geo->removePays($p);
    }

    public function creerVille(int $paysId, string $nom): Ville
    {
        $this->geo->getPays($paysId);
        $v = new Ville($paysId, $nom);
        $this->villeLibre($paysId, $v->nom(), null);
        $this->geo->saveVille($v);

        return $v;
    }

    public function modifierVille(int $id, int $paysId, string $nom): Ville
    {
        $v = $this->geo->getVille($id);
        $this->geo->getPays($paysId);
        $v->modifier($paysId, $nom);
        $this->villeLibre($paysId, $v->nom(), $id);
        $this->geo->saveVille($v);

        return $v;
    }

    public function supprimerVille(int $id): void
    {
        $this->geo->removeVille($this->geo->getVille($id));
    }

    private function codePaysLibre(string $code, ?int $sauf): void
    {
        $p = $this->geo->findPaysByCode($code);
        if ($p && $p->id() !== $sauf) {
            throw new DomainException(sprintf('Le pays « %s » existe déjà.', $code), 'code_pris');
        }
    }

    private function villeLibre(int $paysId, string $nom, ?int $sauf): void
    {
        if ($this->geo->villeExiste($paysId, $nom, $sauf)) {
            throw new DomainException(sprintf('La ville « %s » existe déjà dans ce pays.', $nom), 'ville_existante');
        }
    }
}
