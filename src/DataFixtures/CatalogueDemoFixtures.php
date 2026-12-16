<?php

namespace App\DataFixtures;

use App\Entity\AvecImpression;
use App\Entity\Civilite;
use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\DemandeDevis;
use App\Entity\DemandeDevisHistorique;
use App\Entity\DemandeDevisLigne;
use App\Entity\Face;
use App\Entity\Fonction;
use App\Entity\Genre;
use App\Entity\Ligne;
use App\Entity\Localite;
use App\Entity\MessageContact;
use App\Entity\Orientation;
use App\Entity\Panneau;
use App\Entity\Partenaire;
use App\Entity\SansImpression;
use App\Entity\SousType;
use App\Entity\Specification;
use App\Entity\Substrat;
use App\Entity\Superficie;
use App\Entity\Taxe;
use App\Entity\Type;
use App\Entity\TypeClient;
use App\Entity\User;
use App\Entity\Validation;
use App\Entity\Zone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Données de démonstration du catalogue historique et du site public : référentiels, caractéristiques des panneaux,
 * faces, commandes du site (avec/sans impression, validations), demandes de devis, messages de contact, partenaires.
 * Complète {@see GestionDemoFixtures} pour qu'aucune table ne soit vide.
 */
final class CatalogueDemoFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [GestionDemoFixtures::class];
    }

    /** @template T of object @param class-string<T> $classe @param list<array<string,mixed>> $lignes @return list<T> */
    private function referentiel(ObjectManager $m, string $classe, array $lignes): array
    {
        $out = [];
        foreach ($lignes as $l) {
            $o = new $classe();
            foreach ($l as $champ => $v) {
                $o->{'set'.ucfirst($champ)}($v);
            }
            $m->persist($o);
            $out[] = $o;
        }

        return $out;
    }

    public function load(ObjectManager $m): void
    {
        $admin = $m->getRepository(User::class)->findOneBy(['email' => UserFixtures::COMPTES['direction']['email']]);

        $types = $this->referentiel($m, Type::class, [['libelle' => 'Panneau grand format', 'code' => 'PGF'], ['libelle' => 'Panneau 4x3', 'code' => 'P43'], ['libelle' => 'Mobilier urbain', 'code' => 'MUR'], ['libelle' => 'Affichage aéroportuaire', 'code' => 'AER']]);
        $sousTypes = $this->referentiel($m, SousType::class, [['libelle' => 'Mono-face', 'code' => 'MONO'], ['libelle' => 'Double face', 'code' => 'DBL'], ['libelle' => 'Trivision', 'code' => 'TRI'], ['libelle' => 'Abribus', 'code' => 'ABR']]);
        $localites = $this->referentiel($m, Localite::class, [['libelle' => 'Centre-ville'], ['libelle' => 'Zone résidentielle'], ['libelle' => 'Zone industrielle'], ['libelle' => 'Axe routier majeur'], ['libelle' => 'Entrée de ville'], ['libelle' => 'Aéroport']]);
        $this->referentiel($m, Taxe::class, [['libelle' => 'TVA', 'pourcent' => '18'], ['libelle' => 'TSP (taxe spéciale publicité)', 'pourcent' => '3'], ['libelle' => 'Taxe municipale', 'pourcent' => '2']]);
        $orient = $this->referentiel($m, Orientation::class, [['libelle' => 'Nord', 'code' => 'N'], ['libelle' => 'Sud', 'code' => 'S'], ['libelle' => 'Est', 'code' => 'E'], ['libelle' => 'Ouest', 'code' => 'O']]);
        $substrats = $this->referentiel($m, Substrat::class, [['libelle' => 'Bâche 510 g', 'code' => 'B510'], ['libelle' => 'Bâche microperforée', 'code' => 'BMP'], ['libelle' => 'Papier affiche 4 x 3', 'code' => 'PAP']]);
        $superficies = $this->referentiel($m, Superficie::class, [['libelle' => 'Moins de 5 m²', 'code' => 'S1'], ['libelle' => '5 à 12 m²', 'code' => 'S2'], ['libelle' => 'Plus de 12 m²', 'code' => 'S3']]);
        $specs = $this->referentiel($m, Specification::class, [['libelle' => 'Éclairage LED', 'code' => 'LED'], ['libelle' => 'Structure haubanée', 'code' => 'HAU'], ['libelle' => 'Emplacement premium', 'code' => 'PRE'], ['libelle' => 'Visible des deux sens', 'code' => 'DBS']]);
        $zones = $this->referentiel($m, Zone::class, [
            ['libelle' => 'Abidjan', 'code' => 'ABJ', 'zoom' => '11', 'centreLat' => '5.3600', 'centreLng' => '-4.0083'], ['libelle' => 'Centre', 'code' => 'CTR', 'zoom' => '8', 'centreLat' => '7.6906', 'centreLng' => '-5.0300'],
            ['libelle' => 'Nord', 'code' => 'NRD', 'zoom' => '8', 'centreLat' => '9.4580', 'centreLng' => '-5.6296'], ['libelle' => 'Ouest', 'code' => 'OUE', 'zoom' => '8', 'centreLat' => '7.4125', 'centreLng' => '-7.5538'],
            ['libelle' => 'Sud-Ouest', 'code' => 'SOU', 'zoom' => '8', 'centreLat' => '4.7485', 'centreLng' => '-6.6363'], ['libelle' => 'Est', 'code' => 'EST', 'zoom' => '8', 'centreLat' => '6.7297', 'centreLng' => '-3.4964'],
        ]);
        $typesClient = $this->referentiel($m, TypeClient::class, [['code' => 'ENT', 'libelle' => 'Entreprise'], ['code' => 'AGE', 'libelle' => 'Agence de communication'], ['code' => 'INS', 'libelle' => 'Institution publique'], ['code' => 'PAR', 'libelle' => 'Particulier']]);
        $this->referentiel($m, Civilite::class, [['code' => 'Mme', 'libelle' => 'Madame'], ['code' => 'Mlle', 'libelle' => 'Mademoiselle']]);
        $this->referentiel($m, Fonction::class, [['libelle' => 'Directeur marketing', 'code' => 'DM'], ['libelle' => 'Responsable communication', 'code' => 'RC'], ['libelle' => 'Directeur général', 'code' => 'DG'], ['libelle' => 'Chargé de campagne', 'code' => 'CC']]);
        $this->referentiel($m, Genre::class, [['code' => 'F', 'libelle' => 'Féminin']]);
        $m->flush();

        // Caractéristiques des panneaux du parc
        $panneaux = $m->getRepository(Panneau::class)->findBy([], ['code' => 'ASC']);
        foreach ($panneaux as $i => $p) {
            $code = (string) $p->getCode();
            $type = str_starts_with($code, 'MU') ? 2 : (str_starts_with($code, 'AER') ? 3 : (str_starts_with($code, '4X3') ? 1 : 0));
            $p->setType($types[$type])->setSousType($sousTypes[str_starts_with($code, 'MU') ? 3 : $i % 3])->setOrientation($orient[$i % 4])->setSubstrat($substrats[$type === 1 ? 2 : $i % 2])
                ->setSuperficie($superficies[(float) $p->getSurface() < 5 ? 0 : ((float) $p->getSurface() <= 12 ? 1 : 2)])->setSpecification($specs[$i % 4])
                ->setLocalite($localites[$type === 3 ? 5 : ($i % 5)])->setZone($zones[$this->zone((string) $p->getCommune())])->setVedette($i % 6 === 0)->setTrafic(15000 + ($i * 3700) % 60000)->setGamme(['Premium', 'Standard', 'Éco'][$i % 3]);
            $p->setCreatedBy($admin);
        }
        // Types de client
        foreach ($m->getRepository(Client::class)->findBy([], ['id' => 'ASC']) as $i => $c) {
            $c->setTypeClient($typesClient[str_contains((string) $c->getNom(), 'Havas') ? 1 : 0]);
        }
        $m->flush();

        // Faces (deux par panneau pour les grands formats et aéroports)
        $faces = [];
        foreach ($panneaux as $i => $p) {
            if (str_starts_with((string) $p->getCode(), '4X3') && $i % 2) {
                continue;
            }
            foreach (['A', 'B'] as $k => $lettre) {
                $f = (new Face())->setCode($p->getCode().'-'.$lettre)->setNumFace((string) ($k + 1))->setPrix((string) ($p->getTarifMensuel() ?: 100000))->setPanneau($p)
                    ->setEtat(['Libre', 'Libre', 'Reserve', 'Encours'][($i + $k) % 4])->setImagePrincipale($p->getVignette())->setLegende('Face '.$lettre.' — '.$p->getLocalisation());
                $m->persist($f);
                $faces[] = $f;
            }
        }
        $m->flush();

        // Clients pour les commandes / demandes
        $clients = $m->getRepository(Client::class)->findBy([], ['id' => 'ASC']);
        $aujourdhui = new \DateTime('today');

        // Commandes du site (flux historique avec/sans impression + validations)
        $etats = ['devis_attente', 'proforma_attente_validation', 'contrat_attente_creation', 'contrat_attente_validation', 'contrat_en_cours', 'contrat_en_cours', 'contrat_cloture', 'contrat_cloture'];
        foreach ($etats as $n => $etat) {
            $client = $clients[$n % count($clients)];
            $debut = (clone $aujourdhui)->modify(sprintf('%+d days', ($n - 4) * 20));
            $fin = (clone $debut)->modify('+60 days');
            $c = (new Commande())->setCode(sprintf('CMD-%s-%04d', $aujourdhui->format('Y'), $n + 1))->setLibelle('Campagne '.$client->getNom())->setClient($client)->setDateCommande((clone $debut)->modify('-15 days'))
                ->setDateDebut($debut)->setDateFin($fin)->setEtat($etat)->setNombreJour('60');
            $loc = 600000 + $n * 150000;
            $c->setMontantLocation((string) $loc)->setMontantImpression((string) (120000 * ($n % 3)))->setMontantPose((string) (60000 * ($n % 3)))->setMontantProvisoire((string) ($loc / 2))->setMontant((string) ($loc + 180000 * ($n % 3)))->setImpressionVisuelle($n % 2 ? 'oui' : 'non');
            if ($n % 2) {
                $a = (new AvecImpression())->setEtape('etape_'.min(7, $n))->setDateEnvoiVisuel((clone $debut)->modify('-10 days'))->setCommentaireEnvoiVisuel('Visuel reçu par e-mail.');
                if ($n >= 3) {
                    $a->setDateImpressionBat((clone $debut)->modify('-8 days'))->setDateValidationBat((clone $debut)->modify('-6 days'))->setCommentaireValidationBat('BAT validé par le client.')->setDateProgrammationPose((clone $debut)->modify('-3 days'));
                }
                if ($n >= 5) {
                    $a->setDateDebutPose($debut)->setDateFinPose($fin)->setDateRapportPose((clone $debut)->modify('+1 day'))->setCommentairePose('Pose effectuée sans incident.');
                }
                if ($n >= 7) {
                    $a->setDateRapportDepose($fin)->setCommentaireRapportDepose('Dépose conforme.')->setDateFinalisation($fin)->setCommentaireFinalisation('Campagne clôturée.');
                }
                $m->persist($a);
                $c->setAvecImpression($a);
            } else {
                $s = (new SansImpression())->setEtape('etape_'.min(6, $n + 1))->setDateEnvoiBache((clone $debut)->modify('-9 days'))->setCommentaireEnvoiBache('Bâche livrée par le client.');
                if ($n >= 4) {
                    $s->setDateProgrammationPose((clone $debut)->modify('-2 days'))->setCommentaireProgrammationPose('Pose programmée à 6 h.')->setDateRapportPose((clone $debut)->modify('+1 day'))->setCommentRapportPose('RAS.');
                }
                if ($n >= 6) {
                    $s->setDateRapportDepose($fin)->setCommentaireRapportDepose('Dépose conforme.')->setDateFinalisation($fin)->setCommentaireFinalisation('Clôturée.');
                }
                $m->persist($s);
                $c->setSansImpression($s);
            }
            $m->persist($c);
            foreach (array_slice($faces, ($n * 3) % max(1, count($faces) - 3), 2 + $n % 2) as $f) {
                $m->persist((new Ligne())->setCommande($c)->setFace($f)->setPrix((string) ($f->getPrix() ?? 100000))->setDateDebut($debut)->setDateFin($fin));
            }
            foreach (['devis' => 0, 'proforma' => 1, 'contrat' => 2] as $etape => $seuil) {
                if ($n >= $seuil * 2 + 1) {
                    $m->persist((new Validation())->setCommande($c)->setEtape($etape)->setDateValidation((clone $debut)->modify('-'.(14 - $seuil * 4).' days'))->setUser($admin)->setCommentaire(ucfirst($etape).' validé.'));
                }
            }
        }

        // Demandes de devis du site public
        $statuts = [DemandeDevis::ETAT_RECUE, DemandeDevis::ETAT_RECUE, DemandeDevis::ETAT_EN_COURS, DemandeDevis::ETAT_DEVIS_ENVOYE, DemandeDevis::ETAT_ACCEPTEE, DemandeDevis::ETAT_REFUSEE, DemandeDevis::ETAT_ANNULEE];
        $demandeurs = [['Aminata', 'Coulibaly', 'Atlantic Foods'], ['Serge', 'Yapi', 'Yapi Immobilier'], ['Mireille', 'Ahoussou', null], ['Ibrahim', 'Sylla', 'Sylla Transport'], ['Nadège', 'Boka', 'Boka Cosmétiques'], ['Franck', 'Kassi', 'Kassi Auto'], ['Lydie', 'Dago', 'Radio Lagune']];
        foreach ($demandeurs as $n => [$prenom, $nom, $ent]) {
            $cree = new \DateTimeImmutable(sprintf('-%d days', 2 + $n * 4));
            $d = (new DemandeDevis())->setNumero(sprintf('DEV-%s-%04d', $cree->format('Y'), $n + 1))->setPrenom($prenom)->setNom($nom)->setEntreprise($ent)->setEmail(strtolower($prenom.'.'.$nom).'@exemple.ci')->setTelephone('07 0'.$n.' 12 34 5'.$n)
                ->setDateDebutSouhaitee($cree->modify('+30 days'))->setDureeMois([1, 2, 3, 6, 12][$n % 5])->setDureeLibelle([1, 2, 3, 6, 12][$n % 5].' mois')->setMessage('Bonjour, nous souhaitons communiquer sur '.($ent ?? 'notre activité').' à Abidjan.')
                ->setConsentementAt($cree)->setEtat($statuts[$n])->setSource('site')->setIp('196.1.'.(10 + $n).'.8')->setCreatedAt($cree)->setUpdatedAt($cree->modify('+1 day'));
            if ($n >= 2) {
                $d->setTraitePar($admin);
            }
            foreach (array_slice($panneaux, $n * 4, 2 + $n % 2) as $p) {
                $d->addLigne((new DemandeDevisLigne())->setPanneau($p));
            }
            $prec = null;
            foreach (array_slice([DemandeDevis::ETAT_RECUE, DemandeDevis::ETAT_EN_COURS, DemandeDevis::ETAT_DEVIS_ENVOYE, $statuts[$n]], 0, $n < 2 ? 1 : ($n < 3 ? 2 : 4)) as $k => $etat) {
                if ($etat === $prec) {
                    continue;
                }
                $d->addHistorique((new DemandeDevisHistorique())->setAncienEtat($prec)->setNouvelEtat($etat)->setCommentaire($prec ? 'Changement d\'état.' : 'Demande reçue depuis le site.')->setAuteur($prec ? $admin : null)->setCreatedAt($cree->modify('+'.$k.' hours')));
                $prec = $etat;
            }
            $m->persist($d);
        }

        // Messages du formulaire de contact
        foreach ([
            ['Awa', 'Diomandé', MessageContact::OBJET_COMMERCIAL, 'Demande de rendez-vous', 'Je souhaite un rendez-vous pour présenter nos besoins en affichage.'],
            ['Kouamé', 'Brou', MessageContact::OBJET_ASSISTANCE, 'Assistance', 'Je n\'arrive pas à réinitialiser mon mot de passe.'],
            ['Estelle', 'Tano', MessageContact::OBJET_AUTRE, 'Autre demande', 'Proposez-vous des emplacements à Man ?'],
            ['Jean-Marc', 'Gnagne', MessageContact::OBJET_COMMERCIAL, 'Demande de rendez-vous', 'Quels sont vos tarifs pour 3 mois à Yopougon ?'],
            ['Sandrine', 'Ouedraogo', MessageContact::OBJET_AUTRE, 'Autre demande', 'Partenariat média : pouvons-nous échanger ?'],
        ] as $n => [$prenom, $nom, $objet, $lib, $msg]) {
            $t = new \DateTimeImmutable(sprintf('-%d days', 1 + $n * 3));
            $m->persist((new MessageContact())->setPrenom($prenom)->setNom($nom)->setEmail(strtolower($prenom.'.'.$nom).'@exemple.ci')->setTelephone('05 0'.$n.' 44 55 6'.$n)->setObjet($objet)->setObjetLibelle($lib)->setMessage($msg)->setConsentementAt($t)->setIp('41.66.'.$n.'.3')->setCreatedAt($t));
        }

        // Partenaires affichés sur le site public
        foreach (['Orange CI', 'MTN', 'Moov Africa', 'SIFCA', 'Nestlé', 'Société Générale'] as $n => $nom) {
            $m->persist((new Partenaire())->setNom($nom)->setSiteWeb('https://www.'.strtolower(preg_replace('/\W+/', '', $nom)).'.ci')->setOrdre($n + 1)->setActif($n !== 5)->setDateCreation(new \DateTime())->setDateMaj(new \DateTime())->setUserUpdate($admin));
        }
        $m->flush();
    }

    private function zone(string $commune): int
    {
        return match ($commune) {
            'Cocody', 'Marcory', 'Plateau', 'Yopougon', 'Treichville', 'Koumassi', 'Abobo', 'Port-Bouët' => 0,
            'Yamoussoukro', 'Bouaké', 'Bouaflé', 'Dimbokro', 'Séguéla' => 1,
            'Korhogo', 'Ferkessédougou', 'Odienné' => 2,
            'Man', 'Daloa' => 3,
            'San Pedro', 'Soubré', 'Gagnoa', 'Divo' => 4,
            default => 5,
        };
    }
}
