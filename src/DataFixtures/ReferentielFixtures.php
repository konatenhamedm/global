<?php

namespace App\DataFixtures;

use App\Entity\Civilite;
use App\Entity\Fonction;
use App\Entity\Genre;
use App\Entity\Illumination;
use App\Entity\Localite;
use App\Entity\Orientation;
use App\Entity\SousType;
use App\Entity\Specification;
use App\Entity\Substrat;
use App\Entity\Superficie;
use App\Entity\Taille;
use App\Entity\Taxe;
use App\Entity\Type;
use App\Entity\TypeClient;
use App\Entity\Zone;
use App\Gestion\Application\Parametrage\GererGeographie;
use App\Gestion\Application\Parametrage\GererReseaux;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;

/**
 * Données de référence (toutes les tables de paramétrage) : indispensables au fonctionnement, donc utilisables en production.
 *
 *   php bin/console doctrine:fixtures:load --group=reference --append
 *
 * Idempotent : chaque ligne est retrouvée par son code (ou libellé) et créée seulement si elle manque ; rien n'est écrasé ni supprimé.
 */
final class ReferentielFixtures extends Fixture implements FixtureGroupInterface
{
    public const REF_CIVILITE = 'default-civilite';
    public const REF_FONCTION = 'default-fonction';
    public const REF_GENRE = 'default-genre';

    public function __construct(
        private readonly GererGeographie $geographie,
        private readonly GererReseaux $reseaux,
        private readonly Connection $db,
    ) {
    }

    public static function getGroups(): array
    {
        return ['reference'];
    }

    public function load(ObjectManager $m): void
    {
        // ── Personnes
        $civ = $this->assurer($m, Civilite::class, 'code', [['code' => 'M.', 'libelle' => 'Monsieur'], ['code' => 'Mme', 'libelle' => 'Madame'], ['code' => 'Mlle', 'libelle' => 'Mademoiselle']]);
        $fon = $this->assurer($m, Fonction::class, 'code', [
            ['code' => 'ADM', 'libelle' => 'Administrateur'], ['code' => 'DG', 'libelle' => 'Directeur général'], ['code' => 'DM', 'libelle' => 'Directeur marketing'],
            ['code' => 'RC', 'libelle' => 'Responsable communication'], ['code' => 'CC', 'libelle' => 'Chargé de campagne'], ['code' => 'RCO', 'libelle' => 'Responsable commercial'],
            ['code' => 'RO', 'libelle' => 'Responsable des opérations'], ['code' => 'CP', 'libelle' => 'Chef de projet'], ['code' => 'PRO', 'libelle' => 'Poseur / technicien'],
        ]);
        $gen = $this->assurer($m, Genre::class, 'code', [['code' => 'H', 'libelle' => 'Homme'], ['code' => 'F', 'libelle' => 'Femme']]);
        $this->addReference(self::REF_CIVILITE, $civ['M.']);
        $this->addReference(self::REF_FONCTION, $fon['ADM']);
        $this->addReference(self::REF_GENRE, $gen['H']);

        // ── Catalogue : caractéristiques des panneaux
        $this->assurer($m, Type::class, 'code', [
            ['code' => 'PGF', 'libelle' => 'Panneau grand format'], ['code' => 'P43', 'libelle' => 'Panneau 4x3'], ['code' => 'MUR', 'libelle' => 'Mobilier urbain'],
            ['code' => 'AER', 'libelle' => 'Affichage aéroportuaire'], ['code' => 'DIG', 'libelle' => 'Écran digital LED'], ['code' => 'MPE', 'libelle' => 'Mur peint / bâche murale'],
        ]);
        $this->assurer($m, SousType::class, 'code', [
            ['code' => 'MONO', 'libelle' => 'Mono-face'], ['code' => 'DBL', 'libelle' => 'Double face'], ['code' => 'TRI', 'libelle' => 'Trivision'], ['code' => 'ABR', 'libelle' => 'Abribus'],
            ['code' => 'COL', 'libelle' => 'Colonne Morris'], ['code' => 'TOT', 'libelle' => 'Totem'],
        ]);
        $this->assurer($m, Localite::class, 'libelle', array_map(fn ($l) => ['libelle' => $l], ['Centre-ville', 'Zone résidentielle', 'Zone industrielle', 'Axe routier majeur', 'Entrée de ville', 'Aéroport', 'Zone commerciale', 'Campus / université']));
        $this->assurer($m, Taxe::class, 'libelle', [['libelle' => 'TVA', 'pourcent' => '18'], ['libelle' => 'TSP (taxe spéciale publicité)', 'pourcent' => '3'], ['libelle' => 'Taxe municipale', 'pourcent' => '2']]);
        $this->assurer($m, Orientation::class, 'code', [['code' => 'N', 'libelle' => 'Nord'], ['code' => 'S', 'libelle' => 'Sud'], ['code' => 'E', 'libelle' => 'Est'], ['code' => 'O', 'libelle' => 'Ouest']]);
        $this->assurer($m, Substrat::class, 'code', [['code' => 'B510', 'libelle' => 'Bâche 510 g'], ['code' => 'BMP', 'libelle' => 'Bâche microperforée'], ['code' => 'PAP', 'libelle' => 'Papier affiche 4 x 3'], ['code' => 'BLK', 'libelle' => 'Bâche blackout (rétro-éclairé)']]);
        $this->assurer($m, Superficie::class, 'code', [['code' => 'S1', 'libelle' => 'Moins de 5 m²'], ['code' => 'S2', 'libelle' => '5 à 12 m²'], ['code' => 'S3', 'libelle' => 'Plus de 12 m²']]);
        $this->assurer($m, Specification::class, 'code', [['code' => 'LED', 'libelle' => 'Éclairage LED'], ['code' => 'HAU', 'libelle' => 'Structure haubanée'], ['code' => 'PRE', 'libelle' => 'Emplacement premium'], ['code' => 'DBS', 'libelle' => 'Visible des deux sens']]);
        $this->assurer($m, Zone::class, 'code', [
            ['code' => 'ABJ', 'libelle' => 'Abidjan', 'zoom' => '11', 'centreLat' => '5.3600', 'centreLng' => '-4.0083'], ['code' => 'CTR', 'libelle' => 'Centre', 'zoom' => '8', 'centreLat' => '7.6906', 'centreLng' => '-5.0300'],
            ['code' => 'NRD', 'libelle' => 'Nord', 'zoom' => '8', 'centreLat' => '9.4580', 'centreLng' => '-5.6296'], ['code' => 'OUE', 'libelle' => 'Ouest', 'zoom' => '8', 'centreLat' => '7.4125', 'centreLng' => '-7.5538'],
            ['code' => 'SOU', 'libelle' => 'Sud-Ouest', 'zoom' => '8', 'centreLat' => '4.7485', 'centreLng' => '-6.6363'], ['code' => 'EST', 'libelle' => 'Est', 'zoom' => '8', 'centreLat' => '6.7297', 'centreLng' => '-3.4964'],
        ]);
        $this->assurer($m, TypeClient::class, 'code', [['code' => 'ENT', 'libelle' => 'Entreprise'], ['code' => 'AGE', 'libelle' => 'Agence de communication'], ['code' => 'INS', 'libelle' => 'Institution publique'], ['code' => 'PAR', 'libelle' => 'Particulier'], ['code' => 'ONG', 'libelle' => 'ONG / association']]);
        $this->assurer($m, Taille::class, 'code', [
            ['code' => 'TAI-12', 'dimension' => '12 m² (4 x 3)'], ['code' => 'TAI-18', 'dimension' => '18 m² (6 x 3)'], ['code' => 'TAI-43', 'dimension' => '4 x 3 m'],
            ['code' => 'TAI-AB', 'dimension' => 'Abribus 1,2 x 1,8 m'], ['code' => 'TAI-32', 'dimension' => '32 m² (8 x 4)'], ['code' => 'TAI-DG', 'dimension' => 'Écran LED 6 x 3 m'],
        ]);
        $this->assurer($m, Illumination::class, 'code', [['code' => 'ILL-01', 'libelle' => 'Rétro-éclairé'], ['code' => 'ILL-02', 'libelle' => 'Non éclairé'], ['code' => 'ILL-03', 'libelle' => 'Éclairage frontal (projecteurs)']]);
        $m->flush();

        $this->geographieEtReseaux();
    }

    /** Pays, villes et réseaux (créés par les cas d'usage du backoffice, uniquement s'ils manquent). */
    private function geographieEtReseaux(): void
    {
        $existe = fn (string $sql, array $p) => (bool) $this->db->fetchOne($sql, $p);
        $pays = ['CI' => "Côte d'Ivoire", 'BF' => 'Burkina Faso', 'SN' => 'Sénégal', 'ML' => 'Mali'];
        $villes = [
            'CI' => ['Abidjan', 'Bouaké', 'Korhogo', 'San Pedro', 'Yamoussoukro', 'Daloa', 'Man', 'Adzopé', 'Gagnoa', 'Abengourou', 'Odienné', 'Bondoukou', 'Divo', 'Soubré', 'Séguéla', 'Ferkessédougou', 'Dimbokro', 'Bouaflé', 'Grand-Bassam', 'Aboisso', 'Sassandra', 'Agboville'],
            'BF' => ['Ouagadougou', 'Bobo-Dioulasso'], 'SN' => ['Dakar', 'Thiès'], 'ML' => ['Bamako'],
        ];
        $ids = [];
        foreach ($pays as $code => $nom) {
            if (!$existe('SELECT id FROM gestion_pays WHERE code = ?', [$code])) {
                $this->geographie->creerPays($code, $nom);
            }
            $ids[$code] = (int) $this->db->fetchOne('SELECT id FROM gestion_pays WHERE code = ?', [$code]);
            foreach ($villes[$code] as $v) {
                if (!$existe('SELECT id FROM gestion_ville WHERE pays_id = ? AND nom = ?', [$ids[$code], $v])) {
                    $this->geographie->creerVille($ids[$code], $v);
                }
            }
        }
        $reseaux = [
            ['GRAND_FORMAT', 'Grands formats (Abidjan)', "Panneaux 12 à 18 m² sur les grands axes du district d'Abidjan.", 1, true],
            ['4X3', '4x3 (intérieur du pays)', "Faces 4 x 3 m dans les villes de l'intérieur.", 2, true],
            ['AEROPORT', 'Aéroports (Bouaké, Korhogo, San Pedro)', "Faces en halls d'arrivée et d'embarquement.", 3, true],
            ['MOBILIER_URBAIN', 'Mobilier urbain (abribus)', "Abribus et colonnes d'Abidjan.", 4, true],
            ['DIGITAL', 'Écrans digitaux (à venir)', 'Réseau en préparation.', 5, false],
        ];
        foreach ($reseaux as [$code, $libelle, $desc, $ordre, $actif]) {
            if (!$existe('SELECT id FROM gestion_reseau WHERE code = ?', [$code])) {
                $this->reseaux->creer($code, $libelle, $desc, $ids['CI'], $ordre, $actif);
            }
        }
    }

    /**
     * @template T of object
     * @param class-string<T> $classe
     * @param list<array<string,mixed>> $lignes
     * @return array<string,T> objets indexés par la valeur de $cle
     */
    private function assurer(ObjectManager $m, string $classe, string $cle, array $lignes): array
    {
        $out = [];
        foreach ($lignes as $l) {
            $o = $m->getRepository($classe)->findOneBy([$cle => $l[$cle]]);
            if (!$o) {
                $o = new $classe();
                foreach ($l as $champ => $v) {
                    $o->{'set'.ucfirst($champ)}($v);
                }
                $m->persist($o);
            }
            $out[$l[$cle]] = $o;
        }
        $m->flush();

        return $out;
    }
}
