<?php

namespace App\Gestion\Infrastructure\Document;

use App\Gestion\Domain\Model\ContratLocation;

/** Modèle d'affichage du « Contrat de publicité » (gabarit Global Outdoor Systems), partagé par les rendus Word, PDF et Excel. */
final class ContratVue
{
    public const NAVY = '1E405F';

    public static function fcfa(int $v): string
    {
        return number_format($v, 0, ',', ' ').' CFA';
    }

    /** @param array<string,mixed> $client coordonnées du client (adresse, email, contact…) @param array<string,mixed> $soc */
    public static function construire(ContratLocation $c, array $client, array $soc, bool $signer): array
    {
        $totaux = [['LOCATION MENSUELLE TOTAL HT :', self::fcfa($c->loyerMensuelHt()), false]];
        if ($c->remisePct() > 0) {
            $totaux[] = [sprintf('Remise commerciale %s %% :', rtrim(rtrim(number_format($c->remisePct(), 2, ',', ''), '0'), ',')), '− '.self::fcfa($c->montantRemise()), false];
        }
        if ($c->montantTaxesEnSus() > 0) {
            $totaux[] = ['Taxes ODP / TM facturées en sus :', self::fcfa($c->montantTaxesEnSus()), false];
        }
        $totaux[] = ['MONTANT TOTAL DU CONTRAT HT :', self::fcfa($c->montantTotalHt()), true];

        $lignes = [];
        foreach ($c->lignes() as $l) {
            $lignes[] = [$l->reference(), (string) $l->emplacement(), (string) $l->eclairage(), (string) $l->format(), $l->dateDebut()->format('d/m/Y'), $l->dateFin()->format('d/m/Y'), self::fcfa($l->loyerMensuelHt())];
        }

        return [
            'societe' => $soc,
            'numero' => $c->numero(),
            'version' => 'v1',
            'commercial' => (string) $c->commercialNom(),
            'client' => $c->clientNom(),
            'attention' => (string) ($c->clientContact() ?? ($client['contactNom'] ?? '')),
            'adresse' => (string) ($client['adresse'] ?? ''),
            'tel' => (string) ($client['contact'] ?? ''),
            'email' => (string) ($client['email'] ?? ''),
            'termes' => (string) ($c->termesPaiement() ?? ''),
            'marque' => (string) ($c->marque() ?? ''),
            'lignes' => $lignes,
            'nbFaces' => count($lignes),
            'totaux' => $totaux,
            'specifiques' => (string) ($c->conditionsVente() ?? ''),
            'sommaire' => self::SOMMAIRE,
            'cgv' => self::cgv(),
            'signer' => $signer,
            'date' => date('d/m/Y'),
        ];
    }

    /** @return list<array{titre:?string,texte:string}> */
    public static function cgv(): array
    {
        $out = [];
        foreach (preg_split('/\R/', trim((string) file_get_contents(__DIR__.'/cgv.txt'))) as $l) {
            if (str_starts_with($l, '## ')) {
                $out[] = ['titre' => substr($l, 3), 'texte' => ''];
            } elseif ($l !== '') {
                $out[] = ['titre' => null, 'texte' => $l];
            }
        }

        return $out;
    }

    public const SOMMAIRE = [
        'Tous les loyers sont payables en F.CFA et non indexés sur le cours d\'une autre monnaie. Les paiements effectués dans une monnaie autre que l\'Euro seront calculés suivant un taux de conversion de monnaie appliqué par le Contractant à la date du paiement. Les prix du contrat sont libellés en francs CFA et convenus à une parité fixe actuelle avec l\'euro de 655,957 F CFA pour 1 Euro. Si cette parité venait à varier de plus de 5 % en plus ou en moins, les prix en F CFA seront réajustés.',
        'Tous les prix sont spécifiés hors TVA et autres taxes publicitaires ; la TVA et les autres taxes seront appliquées au taux en vigueur au jour de facturation. Toute variation de TVA ou addition de quelque taxe que ce soit influera sur la valeur du contrat, à partir de la mise en application de cette nouvelle taxe avec ajout de la pleine valeur d\'une telle variation.',
        'Voir date de début telle qu\'elle est définie dans les clauses 1.5, 4.1, et 5.1 / Voir la clause 5.2 pour l\'escalade / Voir la limitation de marques dans la clause 2.6',
    ];
}
