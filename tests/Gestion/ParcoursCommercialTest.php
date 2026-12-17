<?php

namespace App\Tests\Gestion;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Parcours complet : fiche panneau → contrat → signature → paiement → ventes, occupation, rentabilité, relances. */
final class ParcoursCommercialTest extends GestionWebTestCase
{
    public function testContratDeLaSaisieALaRentabilite(): void
    {
        $client = $this->client();
        $p1 = $this->panneau('IVC BKE 003 a');
        $p2 = $this->panneau('IVC DAT 004 a', 90000);
        $this->authentifier(['ROLE_DIRECTION']);

        // Réseau + coûts du panneau (direction uniquement)
        $r = $this->api('PUT', '/api/gestion/panneaux/'.$p1->getId().'/fiche', [
            'reseau' => '4X3', 'loyerLandlordMensuel' => 20000, 'taxeOdpMensuelle' => 12000, 'taxeMunicipaleParM2' => 1000, 'surfaceM2' => 12,
            'electriciteMensuelle' => 5000, 'taxeFonciereMensuelle' => 3000, 'tarifMensuelHt' => 80000,
        ]);
        self::assertSame(200, $r['status'], $r['raw']);
        self::assertSame(12000, $r['json']['coutsMensuels']['taxeMunicipale']); // 12 m² × 1 000

        // Création du contrat : 1 panneau avec loyer de la fiche, remise 10 %
        $r = $this->api('POST', '/api/gestion/contrats', [
            'clientId' => $client->getId(), 'marque' => 'Brand X', 'remisePct' => 10, 'termesPaiement' => '50 % à la commande',
            'lignes' => [['panneauId' => $p1->getId(), 'dateDebut' => '2026-04-15', 'dateFin' => '2026-05-14', 'taxesEnSus' => true]],
        ]);
        self::assertSame(201, $r['status'], $r['raw']);
        $c = $r['json'];
        self::assertMatchesRegularExpression('/^GIVC-\d{4}-0001$/', $c['numero']);
        self::assertSame(80000, $c['montantLocationBrutHt']);
        self::assertSame(8000, $c['montantRemise']);
        self::assertSame(24000, $c['montantTaxesEnSus']); // ODP 12 000 + TM 12 000, 1 mois
        self::assertSame(96000, $c['montantTotalHt']);
        self::assertSame('BROUILLON', $c['statut']);

        // Doublon de période sur le même panneau refusé
        $r = $this->api('POST', '/api/gestion/contrats', ['clientId' => $client->getId(), 'lignes' => [
            ['panneauId' => $p2->getId(), 'dateDebut' => '2026-04-01', 'dateFin' => '2026-04-30'],
            ['panneauId' => $p2->getId(), 'dateDebut' => '2026-04-15', 'dateFin' => '2026-05-15'],
        ]]);
        self::assertSame(422, $r['status']);
        self::assertSame('panneau_double', $r['json']['code']);

        $id = $c['id'];
        self::assertSame('EN_ATTENTE', $this->api('POST', "/api/gestion/contrats/$id/envoyer")['json']['statut']);

        // Alerte de relance : le contrat envoyé il y a 10 jours n'a pas été signé
        $this->em->getConnection()->executeStatement('UPDATE gestion_contrat_location SET envoye_le = :d', ['d' => (new \DateTimeImmutable('-10 days'))->format('Y-m-d H:i:s')]);
        $alertes = $this->api('GET', '/api/gestion/alertes')['json'];
        self::assertSame('CONTRAT', $alertes[0]['type']);
        self::assertGreaterThanOrEqual(3, $alertes[0]['joursRetard']);
        // Une relance repousse l'échéance
        self::assertSame(201, $this->api('POST', "/api/gestion/contrats/$id/relances", ['canal' => 'TELEPHONE', 'note' => 'Rappelé'])['status']);
        self::assertSame([], $this->api('GET', '/api/gestion/alertes')['json']);

        // Signature → le panneau devient occupé
        self::assertSame('SIGNE', $this->api('POST', "/api/gestion/contrats/$id/signer")['json']['statut']);
        $occ = $this->api('GET', '/api/gestion/occupation?date=2026-04-20')['json'];
        self::assertSame(2, $occ['total']['total']);
        self::assertSame(1, $occ['total']['occupes']);
        self::assertEquals(50.0, $occ['total']['taux']);
        self::assertSame(0, $this->api('GET', '/api/gestion/occupation?date=2026-06-01')['json']['total']['occupes']);

        // Paiements : TTC = 80 000 − 8 000 = 72 000 + TVA 12 960 + TSP 2 160 + taxes 24 000 = 111 120
        $ttc = $this->api('GET', "/api/gestion/contrats/$id")['json']['montantTotalTtc'];
        self::assertSame(111120, $ttc);
        self::assertSame('PARTIEL', $this->api('POST', "/api/gestion/contrats/$id/paiements", ['montant' => 50000])['json']['statutPaiement']);
        self::assertSame(422, $this->api('POST', "/api/gestion/contrats/$id/paiements", ['montant' => 999999])['status']);
        self::assertSame('PAYE', $this->api('POST', "/api/gestion/contrats/$id/paiements", ['montant' => 61120])['json']['statutPaiement']);

        // Historique : 2 encaissements avec mode et référence ; annuler le dernier ramène le contrat à « partiel »
        $hist = $this->api('GET', "/api/gestion/contrats/$id/paiements")['json'];
        self::assertCount(2, $hist);
        $this->api('POST', "/api/gestion/contrats/$id/paiements", ['montant' => 1]); // refusé : déjà soldé
        $this->em->clear();
        $apres = $this->api('DELETE', "/api/gestion/contrats/$id/paiements/".$hist[1]['id'])['json'];
        self::assertSame('PARTIEL', $apres['statutPaiement']);
        self::assertSame(50000, $apres['montantPaye']);
        $r = $this->api('POST', "/api/gestion/contrats/$id/paiements", ['montant' => 61120, 'mode' => 'CHEQUE', 'reference' => 'CHQ-0042', 'datePaiement' => '2026-04-20', 'note' => 'Solde']);
        self::assertSame(201, $r['status'], $r['raw']);
        self::assertSame('CHEQUE', $r['json']['paiements'][1]['mode']);
        self::assertSame('CHQ-0042', $r['json']['paiements'][1]['reference']);
        self::assertSame(422, $this->api('POST', "/api/gestion/contrats/$id/paiements", ['montant' => 10, 'mode' => 'TROC'])['status']);
        self::assertSame(404, $this->api('DELETE', "/api/gestion/contrats/$id/paiements/999999")['status']);

        // Suivi des encaissements
        $e = $this->api('GET', '/api/gestion/encaissements')['json'];
        self::assertSame(111120, $e['totaux']['facture']);
        self::assertSame(111120, $e['totaux']['encaisse']);
        self::assertSame(0, $e['totaux']['reste']);
        self::assertSame(100.0, (float) $e['totaux']['tauxRecouvrement']);
        self::assertContains('CHQ-0042', array_column($e['derniersPaiements'], 'reference'));

        // Ventes d'avril : 16 jours sur 30 → prorata du loyer mensuel, mai : 14/31 (ligne du 15/04 au 14/05)
        $v = $this->api('GET', '/api/gestion/ventes?annee=2026')['json'];
        self::assertSame((int) round(80000 * 16 / 30), $v['clients'][0]['mois'][3]);
        self::assertSame((int) round(80000 * 14 / 31), $v['clients'][0]['mois'][4]);

        // Rentabilité d'un mois complet couvert : revenu mensuel − 20 000 − 12 000 − 12 000 − 5 000 − 3 000
        $this->em->getConnection()->executeStatement("UPDATE gestion_contrat_ligne SET date_debut = '2026-04-01', date_fin = '2026-04-30'");
        $rent = $this->api('GET', '/api/gestion/rentabilite?mois=2026-04')['json'];
        self::assertSame(80000, $rent['lignes'][0]['revenu']);
        self::assertSame(52000, $rent['lignes'][0]['couts']);
        self::assertSame(28000, $rent['lignes'][0]['marge']);
        self::assertEquals(35.0, $rent['lignes'][0]['taux']);

        // Contrat Word + exports
        $this->http->request('GET', "/api/gestion/contrats/$id/document");
        self::assertSame(200, $this->http->getResponse()->getStatusCode());
        self::assertStringContainsString('.docx', (string) $this->http->getResponse()->headers->get('Content-Disposition'));
        foreach (['pdf' => '.pdf', 'excel' => '.xlsx'] as $fmt => $ext) {
            $this->http->request('GET', "/api/gestion/contrats/$id/document?format=$fmt&signature=1");
            self::assertSame(200, $this->http->getResponse()->getStatusCode());
            self::assertStringContainsString($ext, (string) $this->http->getResponse()->headers->get('Content-Disposition'));
        }
        $dash = $this->api('GET', '/api/gestion/dashboard?date=2026-04-20')['json'];
        self::assertEquals(35.0, $dash['tauxMargeMois']);
        $an = $this->api('GET', '/api/gestion/dashboard/analyse?debut=2026-01-01&fin=2026-12-31')['json'];
        self::assertSame('mois', $an['periode']['granularite']);
        self::assertCount(12, $an['serieCa']);
        self::assertGreaterThan(0, $an['ca']['total']);
        self::assertSame(200, $this->api('GET', '/api/gestion/dashboard/analyse?debut=2026-04-01&fin=2026-04-20&reseau=4X3')['status']);
        self::assertGreaterThan(0, $dash['caAnnee']);
    }

    public function testRolesEtAuthentification(): void
    {
        $this->panneau('P1');
        self::assertSame(401, $this->api('GET', '/api/gestion/dashboard')['status']);

        $this->authentifier(['ROLE_USER'], 'client@test.ci'); // client du site public
        self::assertSame(403, $this->api('GET', '/api/gestion/dashboard')['status']);

        $this->authentifier(['ROLE_OPERATION'], 'ops@test.ci');
        self::assertSame(200, $this->api('GET', '/api/gestion/dashboard')['status']);
        self::assertArrayNotHasKey('margeMois', $this->api('GET', '/api/gestion/dashboard')['json']);
        $r = $this->api('POST', '/api/gestion/contrats', []);
        self::assertSame(403, $r['status']);
        self::assertSame(403, $this->api('GET', '/api/gestion/rentabilite')['status']);
        self::assertSame(403, $this->api('GET', '/api/gestion/equipe')['status']);

        $this->authentifier(['ROLE_COMMERCIAL'], 'com@test.ci');
        self::assertSame(200, $this->api('GET', '/api/gestion/ventes')['status']);
        self::assertSame(403, $this->api('GET', '/api/gestion/rentabilite')['status']);
        self::assertSame(403, $this->api('PUT', '/api/gestion/panneaux/1/fiche', ['reseau' => '4X3'])['status']);
        // Un commercial ne voit pas les coûts internes dans la liste des panneaux
        self::assertNull($this->api('GET', '/api/gestion/panneaux')['json']['results'][0]['fiche']);
    }

    public function testImpressionPoseRapportEtPresentation(): void
    {
        $client = $this->client('HAVAS');
        $p = $this->panneau('IVC A 006 b', 0, 60);
        $this->authentifier(['ROLE_DIRECTION']);

        $r = $this->api('POST', '/api/gestion/impressions', [
            'clientId' => $client->getId(), 'panneauId' => $p->getId(), 'montantImpressionHt' => 600000, 'montantPoseHt' => 195000,
            'largeurM' => 12, 'hauteurM' => 5, 'caracteristiquesBache' => 'Bâche 510 g, œillets', 'conditionsVente' => '100 % à la commande',
        ]);
        self::assertSame(201, $r['status'], $r['raw']);
        $id = $r['json']['id'];
        self::assertSame(708000, $r['json']['montantTtc']);
        self::assertEquals(67.5, $r['json']['rentabilite']['taux']); // (600 000 − 195 000) / 600 000

        // Planification, rappel de retrait, photos
        self::assertSame(422, $this->api('POST', "/api/gestion/impressions/$id/planifier", ['datePosePrevue' => '2026-04-10', 'dateRetraitPrevue' => '2026-04-01'])['status']);
        self::assertSame('PLANIFIEE', $this->api('POST', "/api/gestion/impressions/$id/planifier", ['datePosePrevue' => '2026-04-10', 'dateRetraitPrevue' => '2026-05-10'])['json']['statutPose']);
        self::assertSame('POSEE', $this->api('POST', "/api/gestion/impressions/$id/posee", ['date' => '2026-04-10'])['json']['statutPose']);

        $img = $this->imageTemporaire();
        foreach (['PRES', 'MI_CHEMIN'] as $type) {
            $r = $this->api('POST', "/api/gestion/impressions/$id/photos", files: ['fichier' => new UploadedFile($img, 'photo.png', 'image/png', null, true)], form: ['type' => $type]);
            self::assertSame(201, $r['status'], $r['raw']);
            $img = $this->imageTemporaire();
        }
        // Rapport refusé tant que les 3 vues manquent
        $r = $this->api('POST', '/api/gestion/rapports-pose', ['commandeIds' => [$id]]);
        self::assertSame(422, $r['status']);
        self::assertSame('photos_incompletes', $r['json']['code']);

        $this->api('POST', "/api/gestion/impressions/$id/photos", files: ['fichier' => new UploadedFile($img, 'loin.png', 'image/png', null, true)], form: ['type' => 'LOIN']);
        $r = $this->api('POST', '/api/gestion/rapports-pose', ['commandeIds' => [$id]]);
        self::assertSame(201, $r['status'], $r['raw']);
        $rid = $r['json']['id'];
        self::assertSame('A_ENVOYER', $r['json']['etat']);

        // Validation impossible avant envoi, puis suivi envoi → validation conservée
        self::assertSame(422, $this->api('POST', "/api/gestion/rapports-pose/$rid/validation", form: ['note' => 'ok'])['status']);
        self::assertSame('ATTENTE_VALIDATION', $this->api('POST', "/api/gestion/rapports-pose/$rid/envoyer", ['destinataire' => 'havas@test.ci'])['json']['etat']);
        self::assertSame('VALIDE', $this->api('POST', "/api/gestion/rapports-pose/$rid/validation", form: ['note' => 'Conforme'])['json']['etat']);

        // PPT : 1 page de titre + 3 slides par panneau
        $this->http->request('GET', "/api/gestion/rapports-pose/$rid/ppt");
        $fichier = sys_get_temp_dir().'/rp_'.uniqid().'.pptx';
        file_put_contents($fichier, $this->http->getResponse()->getContent());
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($fichier));
        $slides = 0;
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $slides += preg_match('#^ppt/slides/slide\d+\.xml$#', $zip->getNameIndex($i));
        }
        self::assertSame(4, $slides);

        // Photo servie à un utilisateur authentifié
        $photoId = $this->api('GET', "/api/gestion/impressions/$id")['json']['photos'][0]['id'];
        $this->http->request('GET', "/api/gestion/impressions/$id/photos/$photoId");
        self::assertSame(200, $this->http->getResponse()->getStatusCode());
    }

    public function testPropositionsRelancesEtPrevisions(): void
    {
        $client = $this->client('MTN');
        $this->authentifier(['ROLE_COMMERCIAL']);
        $a = $this->api('POST', '/api/gestion/propositions', ['clientId' => $client->getId(), 'objet' => 'Campagne rentrée', 'montantEstimeHt' => 1000000, 'probabilite' => 60, 'envoyeLe' => '2026-01-05'])['json'];
        $b = $this->api('POST', '/api/gestion/propositions', ['clientId' => $client->getId(), 'objet' => 'Aéroports', 'montantEstimeHt' => 500000, 'probabilite' => 20, 'envoyeLe' => '2026-01-06'])['json'];
        self::assertSame(600000, $a['ventePotentielle']);

        $pv = $this->api('GET', '/api/gestion/propositions/previsions')['json'];
        self::assertSame(700000, $pv['ventePotentielle']); // 600 000 + 100 000
        self::assertSame(2, $pv['enAttente']['nombre']);

        self::assertSame('ACCEPTEE', $this->api('POST', '/api/gestion/propositions/'.$a['id'].'/accepter')['json']['statut']);
        self::assertSame(422, $this->api('POST', '/api/gestion/propositions/'.$a['id'].'/refuser')['status']);
        $this->api('POST', '/api/gestion/propositions/'.$b['id'].'/refuser');
        $pv = $this->api('GET', '/api/gestion/propositions/previsions')['json'];
        self::assertEquals(50.0, $pv['tauxTransformation']);
        self::assertSame(0, $pv['ventePotentielle']);
    }

    public function testProformaEtImportExcel(): void
    {
        $this->panneau('IVC BKE 003 a');
        $this->authentifier(['ROLE_DIRECTION']);

        $payload = ['reference' => '0904251', 'client' => 'ARKKANGEL', 'remisePct' => 10,
            'location' => [['libelle' => '8 faces 4x3', 'prixUnitaire' => 80000, 'quantite' => 8]],
            'impression' => [['libelle' => 'Affiches', 'prixUnitaire' => 19000, 'quantite' => 18]],
            'pose' => [['libelle' => 'Pose/dépose', 'prixUnitaire' => 1060000, 'quantite' => 1]]];
        $r = $this->api('POST', '/api/gestion/proformas/calculer', $payload);
        self::assertSame(2351320, $r['json']['totalGeneralTtc']);
        foreach (['excel' => 'xlsx', 'pdf' => 'pdf'] as $route => $ext) {
            $this->http->request('POST', '/api/gestion/proformas/'.$route, [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload));
            self::assertSame(200, $this->http->getResponse()->getStatusCode());
            self::assertStringEndsWith('.'.$ext, (string) $this->http->getResponse()->headers->get('Content-Disposition'));
        }
        self::assertSame(422, $this->api('POST', '/api/gestion/proformas/calculer', ['client' => 'X'])['status']);

        // Proforma enregistrée : numérotation, relecture, modification, documents
        $pf = $this->api('POST', '/api/gestion/proformas', array_merge($payload, ['client' => 'Client test']));
        self::assertSame(201, $pf['status']);
        self::assertMatchesRegularExpression('/^PF-\d{4}-0001$/', $pf['json']['numero']);
        self::assertSame(2351320, $pf['json']['totalTtc']);
        $pid = $pf['json']['id'];
        self::assertSame($payload['reference'] ?? $pf['json']['numero'], $this->api('GET', "/api/gestion/proformas/$pid")['json']['donnees']['reference']);
        $auto = $this->api('POST', '/api/gestion/proformas', ['client' => 'Sans ref', 'location' => [['libelle' => 'F', 'prixUnitaire' => 1000, 'quantite' => 1]]]);
        self::assertSame($auto['json']['numero'], $auto['json']['donnees']['reference']);
        self::assertSame(1, $this->api('GET', '/api/gestion/proformas?q=test')['json']['count']);
        self::assertSame(422, $this->api('POST', '/api/gestion/proformas', ['location' => $payload['location']])['status']);
        self::assertSame(200, $this->api('PUT', "/api/gestion/proformas/$pid", ['client' => 'Autre', 'location' => [['libelle' => 'F', 'prixUnitaire' => 100000, 'quantite' => 1]]])['status']);
        foreach (['pdf', 'excel'] as $f) {
            $this->http->request('GET', "/api/gestion/proformas/$pid/$f");
            self::assertSame(200, $this->http->getResponse()->getStatusCode());
        }

        // Import Excel des réseaux et coûts
        $x = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $x->getActiveSheet()->fromArray([['Référence', 'Catégorie', 'Loyer landlord', 'Taxe ODP', 'Taxe municipale m2', 'Surface m²', 'Électricité', 'Taxe foncière', 'Tarif mensuel'],
            ['IVC BKE 003 a', '4x3 intérieur', 20000, 12000, 1000, 12, 5000, 3000, 80000], ['INCONNU 1', 'Aéroport', 0, 0, 0, 0, 0, 0, 0], ['IVC BKE 003 a', 'Bizarre', 1, 1, 1, 1, 1, 1, 1]]);
        $f = sys_get_temp_dir().'/imp_'.uniqid().'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($x))->save($f);
        $r = $this->api('POST', '/api/gestion/imports/panneaux', files: ['fichier' => new UploadedFile($f, 'reseau.xlsx', null, null, true)]);
        self::assertSame(200, $r['status'], $r['raw']);
        self::assertSame(1, $r['json']['importes']);
        self::assertCount(2, $r['json']['erreurs']);
        $liste = $this->api('GET', '/api/gestion/panneaux')['json']['results'][0];
        self::assertSame('4X3', $liste['reseau']);
        self::assertSame(52000, $liste['fiche']['coutMensuel']);
    }

    public function testEquipe(): void
    {
        $this->authentifier(['ROLE_DIRECTION'], 'dg@test.ci');
        $r = $this->api('POST', '/api/gestion/equipe', ['email' => 'Nouveau@Global.ci', 'nom' => 'KONE', 'prenoms' => 'Awa', 'motDePasse' => 'MotDePasse1', 'role' => 'ROLE_COMMERCIAL']);
        self::assertSame(201, $r['status'], $r['raw']);
        self::assertSame('nouveau@global.ci', $r['json']['email']);
        self::assertSame(422, $this->api('POST', '/api/gestion/equipe', ['email' => 'nouveau@global.ci', 'nom' => 'X', 'motDePasse' => 'MotDePasse1', 'role' => 'ROLE_COMMERCIAL'])['status']);
        self::assertSame(422, $this->api('POST', '/api/gestion/equipe', ['email' => 'a@b.ci', 'nom' => 'X', 'motDePasse' => 'court', 'role' => 'ROLE_COMMERCIAL'])['status']);
        self::assertSame(422, $this->api('POST', '/api/gestion/equipe', ['email' => 'a@b.ci', 'nom' => 'X', 'motDePasse' => 'MotDePasse1', 'role' => 'ROLE_SUPER'])['status']);
        self::assertSame(200, $this->api('PATCH', '/api/gestion/equipe/'.$r['json']['id'].'/role', ['role' => 'ROLE_OPERATION'])['status']);
        $membres = $this->api('GET', '/api/gestion/equipe')['json']['membres'];
        self::assertCount(2, $membres);
    }

    private function imageTemporaire(): string
    {
        $f = sys_get_temp_dir().'/img_'.uniqid().'.png';
        $im = imagecreatetruecolor(40, 30);
        imagepng($im, $f);

        return $f;
    }
}
