<?php

namespace App\DataFixtures;

use App\Entity\Illumination;
use App\Entity\Taille;
use App\Gestion\Application\Client\EnregistrerClient;
use App\Gestion\Application\Contrat\CreerContratCommande;
use App\Gestion\Application\Contrat\GererContrats;
use App\Gestion\Application\Contrat\LigneContratCommande;
use App\Gestion\Application\Impression\CommanderImpressionCommande;
use App\Gestion\Application\Impression\GererImpressions;
use App\Gestion\Application\Panneau\DefinirPhotoPanneau;
use App\Gestion\Application\Panneau\EnregistrerPanneau;
use App\Gestion\Application\Parametrage\GererGeographie;
use App\Gestion\Application\Parametrage\GererReseaux;
use App\Gestion\Application\Port\Utilisateur;
use App\Gestion\Application\Proforma\GererProformas;
use App\Gestion\Application\Proposition\GererPropositions;
use App\Gestion\Application\RapportPose\GererRapportsPose;
use App\Gestion\Domain\Enum\CanalRelance;
use App\Gestion\Domain\Enum\TypePhoto;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;

/**
 * Jeu de démonstration complet : chaque écran du backoffice est alimenté (parc de panneaux avec photos sur 4 réseaux,
 * clients, contrats à tous les statuts, impressions/poses avec photos, rapports de pose, propositions, relances).
 * Tout passe par les cas d'usage de l'application : ce sont donc les règles métier de production qui s'appliquent.
 * Les dates sont relatives à aujourd'hui ; la graine fixe rend le jeu reproductible.
 */
final class GestionDemoFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private readonly GererContrats $contrats,
        private readonly GererImpressions $impressions,
        private readonly GererPropositions $propositions,
        private readonly GererProformas $proformas,
        private readonly GererRapportsPose $rapports,
        private readonly GererReseaux $reseaux,
        private readonly GererGeographie $geographie,
        private readonly EnregistrerPanneau $panneaux,
        private readonly EnregistrerClient $clients,
        private readonly DefinirPhotoPanneau $photoPanneau,
        private readonly Connection $db,
    ) {
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        mt_srand(42);
        $today = new \DateTimeImmutable('today');
        $mois = $today->modify('first day of this month');
        $commerciaux = [
            new Utilisateur(0, UserFixtures::COMPTES['commercial']['email'], 'Awa TRAORE', ['ROLE_COMMERCIAL']),
            new Utilisateur(0, UserFixtures::COMPTES['direction']['email'], 'Claire KOUAME', ['ROLE_DIRECTION']),
        ];

        // ── Paramétrage : pays, villes, réseaux ─────────────────────────────────────────────────────────────────────
        $ci = $this->geographie->creerPays('CI', "Côte d'Ivoire");
        $this->geographie->creerPays('BF', 'Burkina Faso');
        $this->geographie->creerPays('SN', 'Sénégal');
        foreach (['Abidjan', 'Bouaké', 'Korhogo', 'San Pedro', 'Yamoussoukro', 'Daloa', 'Man', 'Adzopé', 'Gagnoa', 'Abengourou', 'Odienné', 'Bondoukou', 'Divo', 'Soubré', 'Séguéla', 'Ferkessédougou', 'Dimbokro', 'Bouaflé'] as $v) {
            $this->geographie->creerVille((int) $ci->id(), $v);
        }
        $this->reseaux->creer('GRAND_FORMAT', 'Grands formats (Abidjan)', 'Panneaux 12 à 18 m² sur les grands axes du district d\'Abidjan.', $ci->id(), 1, true);
        $this->reseaux->creer('4X3', '4x3 (intérieur du pays)', 'Faces 4 x 3 m dans les villes de l\'intérieur.', $ci->id(), 2, true);
        $this->reseaux->creer('AEROPORT', 'Aéroports (Bouaké, Korhogo, San Pedro)', 'Faces en halls d\'arrivée et d\'embarquement.', $ci->id(), 3, true);
        $this->reseaux->creer('MOBILIER_URBAIN', 'Mobilier urbain (abribus)', 'Abribus et colonnes d\'Abidjan.', $ci->id(), 4, true);
        $this->reseaux->creer('DIGITAL', 'Écrans digitaux (à venir)', 'Réseau en préparation.', $ci->id(), 5, false);

        $grand = (new Taille())->setDimension('12 m² (4 x 3)')->setCode('TAI-12');
        $large = (new Taille())->setDimension('18 m² (6 x 3)')->setCode('TAI-18');
        $petit = (new Taille())->setDimension('4 x 3 m')->setCode('TAI-43');
        $abri = (new Taille())->setDimension('Abribus 1,2 x 1,8 m')->setCode('TAI-AB');
        $eclaire = (new Illumination())->setLibelle('Rétro-éclairé')->setCode('ILL-01');
        $non = (new Illumination())->setLibelle('Non éclairé')->setCode('ILL-02');
        foreach ([$grand, $large, $petit, $abri, $eclaire, $non] as $e) {
            $manager->persist($e);
        }
        $manager->flush();

        // ── Parc : [code, commune, localisation, réseau, taille, éclairage, tarif, surface, loyer proprio, ODP, TM/m², électricité, foncier]
        $parc = [
            ['GF-001', 'Cocody', 'Boulevard de France, face Sococe', 'GRAND_FORMAT', $grand, $non, 450000, 12, 150000, 25000, 1500, 35000, 8000],
            ['GF-002', 'Marcory', 'Boulevard Valéry Giscard d\'Estaing', 'GRAND_FORMAT', $grand, $non, 420000, 12, 140000, 25000, 1500, 30000, 8000],
            ['GF-003', 'Plateau', 'Avenue Houdaille', 'GRAND_FORMAT', $large, $eclaire, 550000, 18, 200000, 30000, 1500, 40000, 10000],
            ['GF-004', 'Yopougon', 'Carrefour Siporex', 'GRAND_FORMAT', $grand, $non, 350000, 12, 100000, 20000, 1200, 25000, 6000],
            ['GF-005', 'Treichville', 'Boulevard de Marseille', 'GRAND_FORMAT', $grand, $non, 380000, 12, 120000, 20000, 1200, 28000, 6000],
            ['GF-006', 'Cocody', 'Carrefour de la Riviera Palmeraie', 'GRAND_FORMAT', $large, $eclaire, 520000, 18, 180000, 28000, 1500, 38000, 9000],
            ['GF-007', 'Koumassi', 'Boulevard du Gabon', 'GRAND_FORMAT', $grand, $non, 330000, 12, 90000, 18000, 1200, 22000, 5000],
            ['GF-008', 'Abobo', 'Carrefour Samaké', 'GRAND_FORMAT', $grand, $non, 320000, 12, 90000, 18000, 1200, 22000, 5000],
            ['GF-009', 'Port-Bouët', 'Route de l\'aéroport FHB', 'GRAND_FORMAT', $large, $eclaire, 600000, 18, 220000, 32000, 1500, 42000, 11000],
            ['GF-010', 'Marcory', 'Zone 4, rue Pierre et Marie Curie', 'GRAND_FORMAT', $grand, $non, 400000, 12, 130000, 22000, 1500, 28000, 7000],
            ['GF-011', 'Cocody', 'Angré 8e tranche', 'GRAND_FORMAT', $grand, $non, 410000, 12, 135000, 22000, 1500, 28000, 7000],
            ['GF-012', 'Yopougon', 'Sicogi, face supermarché', 'GRAND_FORMAT', $grand, $non, 340000, 12, 95000, 18000, 1200, 22000, 5000],
            ['4X3-001', 'Yamoussoukro', 'Entrée nord, route de Bouaké', '4X3', $petit, $non, 180000, 12, 50000, 10000, 800, 0, 3000],
            ['4X3-002', 'Daloa', 'Carrefour de la Poste', '4X3', $petit, $non, 160000, 12, 45000, 10000, 800, 0, 3000],
            ['4X3-003', 'Adzopé', 'Sortie Abidjan', '4X3', $petit, $non, 150000, 12, 40000, 8000, 800, 0, 3000],
            ['4X3-004', 'Man', 'Rond-point de la Paix', '4X3', $petit, $non, 150000, 12, 40000, 8000, 800, 0, 3000],
            ['4X3-005', 'Gagnoa', 'Carrefour Dioulabougou', '4X3', $petit, $non, 150000, 12, 42000, 8000, 800, 0, 3000],
            ['4X3-006', 'Abengourou', 'Entrée ville, route d\'Agnibilékrou', '4X3', $petit, $non, 140000, 12, 38000, 8000, 800, 0, 2500],
            ['4X3-007', 'Odienné', 'Place de l\'indépendance', '4X3', $petit, $non, 140000, 12, 38000, 8000, 800, 0, 2500],
            ['4X3-008', 'Bondoukou', 'Boulevard principal', '4X3', $petit, $non, 130000, 12, 35000, 7000, 800, 0, 2500],
            ['4X3-009', 'Divo', 'Carrefour du marché', '4X3', $petit, $non, 130000, 12, 35000, 7000, 800, 0, 2500],
            ['4X3-010', 'Soubré', 'Route de San Pedro', '4X3', $petit, $non, 140000, 12, 38000, 8000, 800, 0, 2500],
            ['4X3-011', 'Séguéla', 'Gare routière', '4X3', $petit, $non, 130000, 12, 35000, 7000, 800, 0, 2500],
            ['4X3-012', 'Ferkessédougou', 'Entrée ville, axe Korhogo', '4X3', $petit, $non, 130000, 12, 35000, 7000, 800, 0, 2500],
            ['4X3-013', 'Dimbokro', 'Carrefour de la gare', '4X3', $petit, $non, 120000, 12, 32000, 7000, 800, 0, 2500],
            ['4X3-014', 'Bouaflé', 'Entrée ville', '4X3', $petit, $non, 120000, 12, 32000, 7000, 800, 0, 2500],
            ['AER-BKE-01', 'Bouaké', 'Aéroport de Bouaké — hall arrivées', 'AEROPORT', $petit, $eclaire, 300000, 8, 90000, 15000, 1000, 20000, 5000],
            ['AER-BKE-02', 'Bouaké', 'Aéroport de Bouaké — salle d\'embarquement', 'AEROPORT', $petit, $eclaire, 280000, 8, 85000, 15000, 1000, 20000, 5000],
            ['AER-KHG-01', 'Korhogo', 'Aéroport de Korhogo — hall arrivées', 'AEROPORT', $petit, $eclaire, 290000, 8, 85000, 15000, 1000, 20000, 5000],
            ['AER-KHG-02', 'Korhogo', 'Aéroport de Korhogo — salle d\'embarquement', 'AEROPORT', $petit, $eclaire, 270000, 8, 80000, 15000, 1000, 20000, 5000],
            ['AER-SPY-01', 'San Pedro', 'Aéroport de San Pedro — hall arrivées', 'AEROPORT', $petit, $eclaire, 310000, 8, 95000, 15000, 1000, 20000, 5000],
            ['AER-SPY-02', 'San Pedro', 'Aéroport de San Pedro — salle d\'embarquement', 'AEROPORT', $petit, $eclaire, 290000, 8, 90000, 15000, 1000, 20000, 5000],
            ['MU-001', 'Plateau', 'Abribus Avenue Franchet d\'Esperey', 'MOBILIER_URBAIN', $abri, $eclaire, 120000, 2, 30000, 5000, 1000, 8000, 1000],
            ['MU-002', 'Cocody', 'Abribus Boulevard Latrille', 'MOBILIER_URBAIN', $abri, $eclaire, 110000, 2, 28000, 5000, 1000, 8000, 1000],
            ['MU-003', 'Marcory', 'Abribus Boulevard VGE', 'MOBILIER_URBAIN', $abri, $eclaire, 100000, 2, 25000, 5000, 1000, 8000, 1000],
            ['MU-004', 'Treichville', 'Abribus Boulevard de Marseille', 'MOBILIER_URBAIN', $abri, $non, 90000, 2, 22000, 4000, 1000, 0, 1000],
        ];
        $panneau = [];
        $tmp = sys_get_temp_dir();
        foreach ($parc as [$code, $commune, $lieu, $reseau, $taille, $eclairage, $tarif, $surface, $loyer, $odp, $tm, $elec, $foncier]) {
            $id = ($this->panneaux)(null, $reseau, [
                'reference' => $code, 'commune' => $commune, 'localisation' => $lieu, 'tailleId' => $taille->getId(), 'illuminationId' => $eclairage->getId(),
                'surfaceM2' => (float) $surface, 'tarifMensuelHt' => $tarif, 'gpsLat' => $this->gps($commune, $lieu)[0], 'gpsLong' => $this->gps($commune, $lieu)[1],
            ], ['loyerLandlord' => $loyer, 'taxeOdp' => $odp, 'tmParM2' => (float) $tm, 'electricite' => $elec, 'taxeFonciere' => $foncier]);
            $nom = PhotoPanneauDemo::generer($tmp, $code, $commune, $lieu, $reseau);
            ($this->photoPanneau)($id, $tmp.'/'.$nom, $nom);
            unlink($tmp.'/'.$nom);
            $panneau[$code] = ['id' => $id, 'tarif' => $tarif, 'reseau' => $reseau];
        }

        // ── Clients ─────────────────────────────────────────────────────────────────────────────────────────────────
        $clients = [];
        foreach ([
            ['Orange CI', 'Marie Koffi', 'marketing@orange-demo.ci', '0707010101', 'Plateau, Immeuble Orange'],
            ['Havas Côte d\'Ivoire', 'Jean Diallo', 'media@havas-demo.ci', '0707020202', 'Cocody Riviera 2'],
            ['SIFCA', 'Paul Bamba', 'communication@sifca-demo.ci', '0707030303', 'Zone 4C, Marcory'],
            ['Nestlé CI', 'Aïcha Touré', 'brand@nestle-demo.ci', '0707040404', 'Yopougon Zone industrielle'],
            ['MTN Côte d\'Ivoire', 'Kevin N\'Guessan', 'pub@mtn-demo.ci', '0505050501', 'Cocody Danga'],
            ['Moov Africa', 'Fatou Cissé', 'marque@moov-demo.ci', '0505050502', 'Plateau, Avenue Chardy'],
            ['Société Générale CI', 'Roland Kouadio', 'communication@sgci-demo.ci', '0101060601', 'Plateau, Avenue Joseph Anoma'],
            ['Brassivoire', 'Mariam Sanogo', 'marketing@brassivoire-demo.ci', '0101060602', 'Treichville, Zone 3'],
            ['Pharmacie Jubilé', 'Dr Yao Kouassi', 'contact@jubile-demo.ci', '0707080808', 'Abobo'],
            ['Cimaf Côte d\'Ivoire', 'Samuel Ouattara', 'marketing@cimaf-demo.ci', '0707090909', 'Vridi'],
            ['Africa Motors', 'Linda Atta', 'pub@africamotors-demo.ci', '0505101010', 'Marcory Zone 4'],
            ['Jumia CI', 'Eric Tano', 'marketing@jumia-demo.ci', '0505111111', 'Cocody Angré'],
        ] as [$ent, $contact, $email, $tel, $adresse]) {
            $clients[$ent] = ($this->clients)(null, ['entreprise' => $ent, 'contact' => $contact, 'email' => $email, 'telephone' => $tel, 'adresse' => $adresse]);
        }
        $noms = array_keys($clients);

        // ── Contrats : chaque panneau a sa propre chronologie, sans chevauchement ──────────────────────────────────
        $codes = array_keys($panneau);
        $curseur = array_fill_keys($codes, $mois->modify('-9 months'));
        $dispo = array_values(array_filter($codes, fn ($c) => !str_starts_with($c, 'MU-') || mt_rand(0, 1)));
        $crees = [];
        for ($i = 0; $i < 34; ++$i) {
            $client = $noms[$i % count($noms)];
            $k = mt_rand(1, 3);
            $choix = array_map(fn ($ix) => $dispo[$ix], (array) array_rand($dispo, $k));
            $debut = max(array_map(fn ($c) => $curseur[$c], $choix))->modify('+'.mt_rand(0, 1).' months');
            if ($debut > $mois->modify('+7 months')) {
                continue;
            }
            $duree = mt_rand(2, 6);
            $fin = $debut->modify('+'.$duree.' months -1 day');
            $lignes = array_map(fn ($c) => new LigneContratCommande($panneau[$c]['id'], $debut, $fin, null, mt_rand(0, 4) === 0), $choix);
            $contrat = $this->contrats->creer(new CreerContratCommande($clients[$client], str_contains($client, 'Havas') ? 'Campagne '.$noms[($i + 3) % count($noms)] : $client, mt_rand(0, 1) ? '50 % à la commande, solde à 30 jours' : '100 % à la commande', null, [0.0, 0.0, 5.0, 10.0][mt_rand(0, 3)], $lignes), $commerciaux[$i % 2]);
            foreach ($choix as $c) {
                $curseur[$c] = $fin->modify('+1 day');
            }
            $id = (int) $contrat->id();
            $envoye = $debut->modify('-'.mt_rand(10, 30).' days');
            $crees[] = ['id' => $id, 'client' => $client, 'debut' => $debut, 'fin' => $fin, 'choix' => $choix];

            if ($i % 11 === 10) { // brouillon
                continue;
            }
            $this->contrats->envoyer($id);
            $this->dater('gestion_contrat_location', 'envoye_le', $envoye, $id);
            if ($i % 11 === 9 && $debut > $today) { // envoyé, jamais signé : alimente les relances
                $this->dater('gestion_contrat_location', 'envoye_le', $today->modify('-'.mt_rand(9, 20).' days'), $id);
                $this->contrats->relancer($id, CanalRelance::TELEPHONE, 'Client en réunion, rappeler en fin de semaine.', $commerciaux[0]);
                $this->dater('gestion_relance', 'date_relance', $today->modify('-6 days'), null, ['cible' => 'CONTRAT', 'cible_id' => $id]);
                continue;
            }
            if ($i % 17 === 5) { // annulé
                $this->contrats->annuler($id);
                continue;
            }
            $this->contrats->signer($id);
            $this->dater('gestion_contrat_location', 'signe_le', $envoye->modify('+'.mt_rand(2, 6).' days'), $id);
            $ttc = $this->contrats->obtenir($id)->montantTotalTtc();
            if ($fin < $today) {
                $this->payer(fn (int $m) => $this->contrats->enregistrerPaiement($id, $m), $ttc);
            } elseif ($debut <= $today) {
                $this->payer(fn (int $m) => $this->contrats->enregistrerPaiement($id, $m), [$ttc, intdiv($ttc, 2), intdiv($ttc, 3), 0][$i % 4]);
            } elseif ($i % 2 === 0) {
                $this->payer(fn (int $m) => $this->contrats->enregistrerPaiement($id, $m), intdiv($ttc, 2));
            }
        }

        // ── Impressions & poses ─────────────────────────────────────────────────────────────────────────────────────
        $rapportables = []; // commandes posées/retirées avec 3 photos, par client
        foreach (array_slice($crees, 0, 20) as $n => $c) {
            $ligne = $c['choix'][0];
            $contratOk = $this->contrats->obtenir($c['id']);
            if ($contratOk->statut()->value !== 'SIGNE') {
                continue;
            }
            $commande = $this->impressions->commander(new CommanderImpressionCommande(
                $clients[$c['client']], $panneau[$ligne]['id'], [403560, 696960, 520000, 310000][$n % 4], [90000, 120000, 100000][$n % 3], '12 m²', 4.0, 3.0,
                ['Bâche 510 g, œillets renforcés', 'Bâche 440 g, finition soudée', 'Bâche microperforée 380 g'][$n % 3], null, [250000, 380000, 300000][$n % 3], $c['id'],
            ));
            $cid = (int) $commande->id();
            $etat = $n % 4;
            if ($etat === 0) {
                continue; // à planifier
            }
            $pose = $c['debut']->modify('-2 days');
            $retrait = $c['fin']->modify('+1 day');
            if ($etat === 1 && $pose < $today) { // planifiée : pose prochaine
                $pose = $today->modify('+'.mt_rand(2, 12).' days');
                $retrait = $pose->modify('+3 months');
            }
            if ($etat === 2 && $pose <= $today && $n % 8 === 2) { // retrait imminent : alimente « retraits proches »
                $retrait = $today->modify('+'.mt_rand(2, 6).' days');
            }
            $this->impressions->planifier($cid, $pose, $retrait);
            if ($etat === 1) {
                continue;
            }
            if ($pose > $today) {
                continue;
            }
            $this->impressions->marquerPosee($cid, $pose);
            foreach (TypePhoto::cases() as $plan) {
                $f = $tmp.'/pose-'.$cid.'-'.$plan->value.'.jpg';
                PhotoPanneauDemo::pose($f, $ligne, $c['client'], $plan->value);
                $this->impressions->ajouterPhoto($cid, $plan, $f, 'pose-'.strtolower($plan->value).'.jpg');
                unlink($f);
            }
            if ($etat === 3 && $retrait <= $today) {
                $this->impressions->marquerRetiree($cid, $retrait);
            }
            $ttc = $this->impressions->obtenir($cid)->montantTtc();
            $this->payer(fn (int $m) => $this->impressions->enregistrerPaiement($cid, $m), [$ttc, intdiv($ttc, 2), 0][$n % 3]);
            $rapportables[$c['client']][] = $cid;
        }

        // ── Rapports de pose : à envoyer, en attente de validation (relance), validé ───────────────────────────────
        $i = 0;
        foreach ($rapportables as $client => $ids) {
            if ($i > 3) {
                break;
            }
            $rapport = $this->rapports->creer($ids);
            $rid = (int) $rapport->id();
            if ($i === 1 || $i === 2) {
                $this->rapports->marquerEnvoye($rid, strtolower(str_replace([' ', '\''], '', $client)).'@client-demo.ci');
                $this->dater('gestion_rapport_pose', 'envoye_le', $today->modify($i === 1 ? '-12 days' : '-20 days'), $rid);
            }
            if ($i === 2) {
                $this->rapports->enregistrerValidation($rid, 'Validé par le client par e-mail, visuels conformes.');
                $this->dater('gestion_rapport_pose', 'valide_le', $today->modify('-15 days'), $rid);
            }
            ++$i;
        }

        // ── Propositions commerciales ──────────────────────────────────────────────────────────────────────────────
        $props = [
            ['Nestlé CI', 'Campagne 8 faces Abidjan — rentrée', 4800000, 60, 12, 'EN_ATTENTE'],
            ['MTN Côte d\'Ivoire', 'Lancement offre data — 12 faces Abidjan', 7200000, 70, 4, 'EN_ATTENTE'],
            ['Moov Africa', 'Réseau 4x3 intérieur du pays — 3 mois', 3600000, 40, 15, 'EN_ATTENTE'],
            ['Jumia CI', 'Black Friday — abribus Abidjan', 1500000, 55, 2, 'EN_ATTENTE'],
            ['Orange CI', 'Extension réseau aéroports', 2400000, 80, 30, 'ACCEPTEE'],
            ['SIFCA', 'Campagne Yamoussoukro Noël', 900000, 30, 45, 'REFUSEE'],
            ['Brassivoire', 'Fêtes de fin d\'année — 6 grands formats', 5400000, 65, 20, 'ACCEPTEE'],
            ['Africa Motors', 'Salon de l\'auto — 4 faces Marcory/Cocody', 2000000, 50, 25, 'REFUSEE'],
            ['Cimaf Côte d\'Ivoire', 'Campagne chantiers — 4x3 intérieur', 2800000, 45, 9, 'EN_ATTENTE'],
            ['Société Générale CI', 'Crédit immo — 3 grands formats Plateau', 3300000, 60, 3, 'EN_ATTENTE'],
        ];
        foreach ($props as $n => [$client, $objet, $montant, $proba, $age, $statut]) {
            $p = $this->propositions->creer($clients[$client], $objet, $montant, $proba, $today->modify('-'.$age.' days'), $n % 3 === 0 ? 'Devis envoyé par e-mail.' : null, $commerciaux[$n % 2]);
            $pid = (int) $p->id();
            if ($statut === 'ACCEPTEE') {
                $this->propositions->accepter($pid);
            } elseif ($statut === 'REFUSEE') {
                $this->propositions->refuser($pid);
            } elseif ($age > 8) {
                $this->propositions->relancer($pid, [CanalRelance::EMAIL, CanalRelance::WHATSAPP, CanalRelance::TELEPHONE][$n % 3], 'Relance : en attente du retour de la direction du client.', $commerciaux[0]);
                $this->dater('gestion_relance', 'date_relance', $today->modify('-'.($age - 6).' days'), null, ['cible' => 'PROPOSITION', 'cible_id' => $pid]);
            }
        }

        $this->proformas($clients, $panneau, $commerciaux[0]);
    }

    /** Une proforma par modèle (location + impression, taxes, impression seule, location 12 mois) pour la liste de démonstration. */
    private function proformas(array $clients, array $panneau, Utilisateur $auteur): void
    {
        $noms = array_keys($clients);
        $c = fn (int $i) => ['clientId' => $clients[$noms[$i % count($noms)]], 'client' => $noms[$i % count($noms)]];
        $base = ['date' => date('Y-m-d'), 'signer' => true, 'conditionsReglement' => '50% à la commande, solde à la pose'];
        $this->proformas->creer($c(0) + $base + ['type' => 'LOCATION_IMPRESSION', 'titre' => 'PROFORMA LOCATION DE 8 SITES - 1 MOIS & IMPRESSION', 'periode' => '01 MOIS', 'remisePct' => 10,
            'location' => [['libelle' => 'Face 4x3', 'prixUnitaire' => 80000, 'quantite' => 8]], 'impression' => [['libelle' => 'Impression 18 affiches', 'prixUnitaire' => 19000, 'quantite' => 18]],
            'pose' => [['libelle' => 'de pose par visuel', 'prixUnitaire' => 10000, 'quantite' => 16]]], $auteur);
        $this->proformas->creer($c(1) + $base + ['type' => 'TAXES', 'periode' => '1 MOIS', 'conditionsReglement' => '100 % à la commande',
            'taxes' => ['campagnes' => 2, 'villes' => [['ville' => 'Bouaké', 'odp' => 12000, 'tm' => 12000, 'faces' => 2], ['ville' => 'Daloa', 'odp' => 24000, 'tm' => 12000, 'faces' => 1], ['ville' => 'Man', 'odp' => 12000, 'tm' => 12000, 'faces' => 1]]]], $auteur);
        $this->proformas->creer($c(2) + $base + ['type' => 'IMPRESSION', 'impressionDescription' => "Pont de Gaulle, vers le Plateau\nFormat : 5m x 12m = 60m²", 'conditionsReglement' => '100% à la commande',
            'impression' => [['libelle' => 'Frontline Supersign 60 m²', 'prixUnitaire' => 850000, 'quantite' => 1]], 'ajustements' => [['libelle' => 'POSE & DÉPOSE DÉJÀ FACTURÉE', 'montant' => 195000], ['libelle' => 'Remise commerciale', 'montant' => 55000]]], $auteur);
        $this->proformas->creer($c(3) + $base + ['type' => 'LOCATION', 'remisePct' => 18, 'locationTitre' => 'LOCATION DE SITE 12 MOIS', 'conditionsReglement' => 'Janvier : 1.131.108F, Avril : 377.036F, Juillet : 377.036F, Novembre : 377.036F',
            'location' => [['libelle' => 'Aéroport de Korhogo', 'prixUnitaire' => 190000, 'quantite' => 12]]], $auteur);
    }

    /** Coordonnées approximatives de la commune + léger décalage reproductible par emplacement (pour la carte de démonstration). */
    private function gps(string $commune, string $lieu): array
    {
        $c = [
            'Cocody' => [5.3600, -3.9900], 'Marcory' => [5.3000, -3.9800], 'Plateau' => [5.3220, -4.0200], 'Yopougon' => [5.3400, -4.0900], 'Treichville' => [5.2900, -4.0100],
            'Koumassi' => [5.2950, -3.9500], 'Abobo' => [5.4200, -4.0200], 'Port-Bouët' => [5.2500, -3.9300], 'Yamoussoukro' => [6.8276, -5.2893], 'Daloa' => [6.8774, -6.4502],
            'Adzopé' => [6.1070, -3.8600], 'Man' => [7.4125, -7.5538], 'Gagnoua' => [6.13, -5.95], 'Gagnoa' => [6.1319, -5.9506], 'Abengourou' => [6.7297, -3.4964],
            'Odienné' => [9.5051, -7.5643], 'Bondoukou' => [8.0402, -2.8000], 'Divo' => [5.8372, -5.3572], 'Soubré' => [5.7850, -6.5940], 'Séguéla' => [7.9611, -6.6731],
            'Ferkessédougou' => [9.5928, -5.1944], 'Dimbokro' => [6.6500, -4.7000], 'Bouaflé' => [6.9900, -5.7442], 'Bouaké' => [7.6906, -5.0300], 'Korhogo' => [9.4580, -5.6296], 'San Pedro' => [4.7485, -6.6363],
        ][$commune] ?? [5.35, -4.0];
        $h = crc32($lieu);

        return [number_format($c[0] + (($h % 200) - 100) / 9000, 6, '.', ''), number_format($c[1] + ((intdiv($h, 200) % 200) - 100) / 9000, 6, '.', '')];
    }

    private function payer(callable $f, int $montant): void
    {
        if ($montant > 0) {
            $f($montant);
        }
    }

    /** Antidate une colonne (les cas d'usage horodatent à « maintenant ») pour que relances et alertes aient du sens. */
    private function dater(string $table, string $colonne, \DateTimeImmutable $date, ?int $id, array $criteres = []): void
    {
        $criteres = $id !== null ? ['id' => $id] : $criteres;
        $this->db->update($table, [$colonne => $date->setTime(10, 0)->format('Y-m-d H:i:s')], $criteres);
    }
}
