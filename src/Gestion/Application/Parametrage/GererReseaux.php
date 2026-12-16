<?php

namespace App\Gestion\Application\Parametrage;

use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Model\Reseau;
use App\Gestion\Domain\Repository\GeographieRepository;
use App\Gestion\Domain\Repository\ReseauRepository;

/** Création et paramétrage des réseaux commerciaux par l'administrateur. */
final class GererReseaux
{
    public function __construct(private readonly ReseauRepository $reseaux, private readonly GeographieRepository $geographie)
    {
    }

    /** @return list<Reseau> */
    public function lister(): array
    {
        return $this->reseaux->all();
    }

    public function creer(string $code, string $libelle, ?string $description, ?int $paysId, int $ordre, bool $actif): Reseau
    {
        $r = new Reseau($code, $libelle, $this->vide($description), $this->pays($paysId), $ordre, $actif);
        $this->verifierCodeLibre($r->code(), null);
        $this->reseaux->save($r);

        return $r;
    }

    public function modifier(int $id, string $code, string $libelle, ?string $description, ?int $paysId, int $ordre, bool $actif): Reseau
    {
        $r = $this->reseaux->get($id);
        $ancien = $r->code();
        $r->modifier($code, $libelle, $this->vide($description), $this->pays($paysId), $ordre, $actif);
        if ($r->code() !== $ancien) {
            if ($this->reseaux->nombrePanneaux($ancien) > 0) {
                throw new DomainException('Ce réseau est utilisé par des panneaux : son code ne peut plus changer (modifiez plutôt son libellé).', 'reseau_utilise');
            }
            $this->verifierCodeLibre($r->code(), $id);
        }
        $this->reseaux->save($r);

        return $r;
    }

    public function supprimer(int $id): void
    {
        $r = $this->reseaux->get($id);
        if (($n = $this->reseaux->nombrePanneaux($r->code())) > 0) {
            throw new DomainException(sprintf('Ce réseau regroupe %d panneau(x) : désactivez-le plutôt que de le supprimer.', $n), 'reseau_utilise');
        }
        $this->reseaux->remove($r);
    }

    public function nombrePanneaux(string $code): int
    {
        return $this->reseaux->nombrePanneaux($code);
    }

    private function verifierCodeLibre(string $code, ?int $sauf): void
    {
        $existant = $this->reseaux->findByCode($code);
        if ($existant && $existant->id() !== $sauf) {
            throw new DomainException(sprintf('Le code « %s » est déjà utilisé par un autre réseau.', $code), 'code_pris');
        }
    }

    private function pays(?int $paysId): ?int
    {
        if ($paysId) {
            $this->geographie->getPays($paysId);
        }

        return $paysId ?: null;
    }

    private function vide(?string $v): ?string
    {
        $v = $v !== null ? trim($v) : null;

        return $v === '' ? null : $v;
    }
}
