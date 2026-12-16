<?php

namespace App\Gestion\Application\Query;

/** Compose le tableau de bord à partir des trois lectures (parc, finance, suivi) : aucune logique d'accès aux données ici. */
final class TableauDeBord
{
    private const DELAI_RELANCE_JOURS = 7;

    public function __construct(
        private readonly ConsultationParc $parc,
        private readonly ConsultationFinance $finance,
        private readonly ConsultationSuivi $suivi,
    ) {
    }

    /** @return array<string,mixed> */
    public function __invoke(\DateTimeImmutable $jour): array
    {
        $rentabilite = $this->finance->rentabilite($jour->format('Y-m'), null);
        $ventes = $this->finance->ventes((int) $jour->format('Y'), null);
        $alertes = $this->suivi->alertes($jour, self::DELAI_RELANCE_JOURS);
        $mensuel = $ventes['totauxMensuels'];

        return [
            'jour' => $jour->format('Y-m-d'),
            'occupation' => $this->parc->occupation($jour),
            'caMois' => $mensuel[(int) $jour->format('n') - 1] ?? 0,
            'caAnnee' => $ventes['total'],
            'margeMois' => $rentabilite['totaux']['marge'],
            'tauxMargeMois' => $rentabilite['totaux']['taux'],
            ...$this->suivi->compteurs(),
            'ventePotentielle' => $this->finance->previsions()['prevision']['ventePotentielle'],
            'retraitsProches' => count(array_filter($alertes, fn ($a) => $a['type'] === 'RETRAIT')),
            'nbAlertes' => count($alertes),
            'serieCa' => array_map(fn (int $v, int $i) => ['mois' => $i + 1, 'montant' => $v], $mensuel, array_keys($mensuel)),
        ];
    }
}
