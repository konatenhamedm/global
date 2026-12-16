<?php

namespace App\Tests\Gestion;

use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

/**
 * Matrice d'accès de l'API : ce qui est public (site vitrine), ce qui demande une connexion, ce qui est réservé à l'équipe.
 * Et le parcours « demande de devis » décrit dans la fiche du site public.
 */
final class SecuriteApiTest extends GestionWebTestCase
{
    /** @return iterable<string, array{string,string}> */
    public static function protegees(): iterable
    {
        foreach ([
            ['DELETE', '/api/panneau/delete/all'], ['POST', '/api/panneau/create'], ['PUT', '/api/panneau/update/1'], ['DELETE', '/api/partenaire/delete/1'],
            ['POST', '/api/taille/create'], ['GET', '/api/client'], ['GET', '/api/client/get/one/1'], ['POST', '/api/client/create'], ['DELETE', '/api/client/delete/all'],
            ['POST', '/api/admin/create'], ['GET', '/api/admin/'], ['GET', '/api/demande-devis'], ['GET', '/api/demande-devis/mine'], ['GET', '/api/demande-devis/get/one/1'],
            ['POST', '/api/demande-devis/update/1'], ['GET', '/api/contact'], ['GET', '/api/auth/send_mail'], ['GET', '/api/commande/'], ['POST', '/api/commande/create'],
            ['GET', '/api/customer/parametres'], ['POST', '/api/generate-proforma'], ['POST', '/api/validation/commande'], ['GET', '/api/gestion/panneaux'],
        ] as [$m, $u]) {
            yield "$m $u" => [$m, $u];
        }
    }

    /** @dataProvider protegees */
    public function testAnonymeRefuse(string $methode, string $uri): void
    {
        self::assertSame(401, $this->api($methode, $uri, $methode === 'GET' ? [] : ['x' => 1])['status'], "$methode $uri doit exiger une connexion");
    }

    public function testRoutesPubliques(): void
    {
        $this->panneau('IVC A 003');
        foreach (['/api/panneau', '/api/panneau/get/one/by/code/IVC A 003', '/api/typeclient/', '/api/taille/', '/api/partenaire', '/api/doc'] as $uri) {
            self::assertSame(200, $this->api('GET', $uri)['status'], "GET $uri doit rester public");
        }
        // les formulaires publics répondent par une validation (422), jamais par un refus d'accès
        foreach (['/api/contact/create', '/api/demande-devis/create', '/api/compte/inscription'] as $uri) {
            self::assertContains($this->api('POST', $uri, ['x' => 1])['status'], [400, 422], "POST $uri doit rester public");
        }
    }

    public function testRolesEtEspaceClient(): void
    {
        $this->panneau('IVC A 003');
        // un client connecté (ROLE_USER) : son espace oui, l'administration non
        $this->connecter('client@test.ci', ['ROLE_USER'], 'CLIENT');
        self::assertSame(200, $this->api('GET', '/api/demande-devis/mine')['status']);
        $refus = $this->api('GET', '/api/demande-devis');
        self::assertSame(403, $refus['status']);
        self::assertSame(403, $refus['json']['code'] ?? null, 'le refus est en JSON, pas en HTML');
        self::assertNotEmpty($refus['json']['message']);
        self::assertSame(403, $this->api('POST', '/api/panneau/create', ['code' => 'X'])['status']);
        self::assertSame(403, $this->api('GET', '/api/client')['status']);
        self::assertSame(403, $this->api('GET', '/api/gestion/panneaux')['status']);
        // l'équipe commerciale gère les demandes, mais ne modifie pas le catalogue
        $this->connecter('com@test.ci', ['ROLE_COMMERCIAL'], 'ADMIN');
        self::assertSame(200, $this->api('GET', '/api/demande-devis')['status']);
        self::assertSame(200, $this->api('GET', '/api/client')['status']);
        self::assertSame(403, $this->api('POST', '/api/panneau/create', ['code' => 'X'])['status']);
        self::assertSame(403, $this->api('GET', '/api/auth/send_mail')['status']);
        // la direction modifie le catalogue
        $this->connecter('dir@test.ci', ['ROLE_DIRECTION'], 'ADMIN');
        self::assertNotContains($this->api('POST', '/api/panneau/create', ['code' => 'X'])['status'], [401, 403]);
    }

    public function testParcoursDemandeDeDevis(): void
    {
        $this->panneau('IVC A 003');
        $corps = [
            'prenom' => 'Awa', 'nom' => 'Koné', 'entreprise' => 'Société X', 'email' => 'awa@exemple.ci', 'telephone' => '+225 07 00 00 00 00',
            'dateDebutSouhaitee' => (new \DateTimeImmutable('+30 days'))->format('Y-m-d'), 'dureeMois' => 3, 'dureeLibelle' => '3 mois', 'message' => 'Lancement produit',
            'consentement' => true, 'client' => null, 'panneaux' => [['code' => 'IVC A 003', 'faces' => []]], 'source' => 'site',
        ];
        // A — sans compte
        $r = $this->api('POST', '/api/demande-devis/create', $corps);
        self::assertSame(201, $r['status'], $r['raw']);
        self::assertMatchesRegularExpression('/^GO-\d{4}-\d{5}$/', $r['json']['data']['numero']);
        self::assertSame('RECUE', $r['json']['data']['etat']);
        $id = $r['json']['data']['id'];
        // validations : consentement obligatoire, code panneau inconnu, e-mail invalide
        self::assertSame(422, $this->api('POST', '/api/demande-devis/create', ['consentement' => false] + $corps)['status']);
        self::assertSame(422, $this->api('POST', '/api/demande-devis/create', ['panneaux' => [['code' => 'INCONNU']]] + $corps)['status']);
        self::assertSame(422, $this->api('POST', '/api/demande-devis/create', ['email' => 'pas-un-mail'] + $corps)['status']);
        // B — le client qui s'inscrit ensuite avec le même e-mail retrouve sa demande
        $this->connecter('awa@exemple.ci', ['ROLE_USER'], 'CLIENT');
        $mine = $this->api('GET', '/api/demande-devis/mine');
        self::assertSame(200, $mine['status'], $mine['raw']);
        self::assertSame($id, $mine['json']['data'][0]['id']);
        self::assertSame('IVC A 003', $mine['json']['data'][0]['panneaux'][0]['code']);
        self::assertSame('RECUE', $mine['json']['data'][0]['etat']);
        // C — l'équipe commerciale traite la demande
        $this->connecter('com@test.ci', ['ROLE_COMMERCIAL'], 'ADMIN');
        self::assertGreaterThanOrEqual(1, count($this->api('GET', '/api/demande-devis')['json']['data'] ?? $this->api('GET', '/api/demande-devis')['json']));
        self::assertSame(200, $this->api('GET', '/api/demande-devis/get/one/'.$id)['status']);
        $maj = $this->api('POST', '/api/demande-devis/update/'.$id, ['etat' => 'DEVIS_ENVOYE', 'commentaire' => 'Devis envoyé par e-mail']);
        self::assertSame(200, $maj['status'], $maj['raw']);
        $this->connecter('awa@exemple.ci', ['ROLE_USER'], 'CLIENT', false);
        self::assertSame('DEVIS_ENVOYE', $this->api('GET', '/api/demande-devis/mine')['json']['data'][0]['etat']);
        // D — message de contact
        $c = $this->api('POST', '/api/contact/create', ['prenom' => 'Awa', 'nom' => 'Koné', 'email' => 'awa@exemple.ci', 'objet' => 'ASSISTANCE', 'objetLibelle' => 'Assistance technique', 'message' => 'Bonjour', 'consentement' => true]);
        self::assertSame(201, $c['status'], $c['raw']);
    }

    public function testChampsPanneauDeLaFiche(): void
    {
        $p = $this->panneau('IVC A 003', 1960000, 60);
        $f = (new \App\Entity\Face())->setCode('IVCA003-A')->setNumFace('1')->setPrix('1960000')->setLegende('Face A : arrivée du pont FHB')->setPanneau($p);
        $this->em->persist($f);
        $this->em->flush();
        $this->em->clear();
        $un = $this->api('GET', '/api/panneau/get/one/by/code/IVC A 003');
        self::assertSame(200, $un['status'], $un['raw']);
        $d = $un['json']['data'] ?? $un['json'];
        foreach (['slug', 'commune', 'gamme', 'trafic', 'gpsConfirme', 'disponible', 'vedette', 'actif', 'tarifMensuel', 'vignette', 'faces', 'surface'] as $champ) {
            self::assertArrayHasKey($champ, $d, "champ « $champ » manquant (fiche §E)");
        }
        self::assertSame('Face A : arrivée du pont FHB', $d['faces'][0]['legende']);
        self::assertSame('ivc-a-003', $d['slug']);
        $liste = $this->api('GET', '/api/panneau');
        $l = ($liste['json']['data'] ?? $liste['json'])[0];
        self::assertArrayHasKey('tarifMensuel', $l);
        self::assertArrayHasKey('disponible', $l);
    }

    public function testInscriptionEnUnAppel(): void
    {
        $corps = ['prenom' => 'Awa', 'nom' => 'Koné', 'entreprise' => 'Société X', 'email' => 'awa@exemple.ci', 'telephone' => '+225 07 00 00 00 00', 'password' => 'MotDePasse#2026', 'consentement' => true];
        $r = $this->api('POST', '/api/compte/inscription', $corps);
        self::assertSame(201, $r['status'], $r['raw']);
        self::assertArrayHasKey('userId', $r['json']['data']);
        self::assertArrayHasKey('clientId', $r['json']['data']);
        $dup = $this->api('POST', '/api/compte/inscription', $corps);
        self::assertSame(409, $dup['status']);
        self::assertSame('Un compte existe déjà avec cette adresse e-mail.', $dup['json']['message'] ?? $dup['json']['errors']['message'] ?? null);
        self::assertSame(422, $this->api('POST', '/api/compte/inscription', ['password' => 'court', 'email' => 'autre@exemple.ci'] + $corps)['status']);
        // la connexion renvoie la fiche client, qui porte l'entreprise (§G)
        $this->http->request('POST', '/api/auth/login_check', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['username' => 'awa@exemple.ci', 'password' => 'MotDePasse#2026']));
        $login = json_decode($this->http->getResponse()->getContent(), true);
        self::assertSame(200, $this->http->getResponse()->getStatusCode(), json_encode($login));
        self::assertArrayHasKey('client', $login['data'] ?? $login);
        $this->http->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.($login['data']['token'] ?? $login['token']));
        $client = $this->api('GET', '/api/client/get/one/'.$r['json']['data']['clientId']);
        self::assertSame(200, $client['status'], $client['raw']);
        self::assertSame('Société X', ($client['json']['data'] ?? $client['json'])['entreprise'] ?? null);
    }

    public function testMotDePasseOublie(): void
    {
        $this->api('POST', '/api/compte/inscription', ['prenom' => 'Awa', 'nom' => 'Koné', 'email' => 'awa@exemple.ci', 'telephone' => '0700000000', 'password' => 'MotDePasse#2026', 'consentement' => true]);
        // réponse identique que l'e-mail existe ou non (ne révèle rien)
        self::assertSame(200, $this->api('POST', '/api/compte/mot-de-passe/demande', ['email' => 'awa@exemple.ci'])['status']);
        self::assertSame(200, $this->api('POST', '/api/compte/mot-de-passe/demande', ['email' => 'inconnu@exemple.ci'])['status']);
        self::assertContains($this->api('POST', '/api/compte/mot-de-passe/reinitialiser', ['token' => 'faux', 'password' => 'NouveauMdp#2026'])['status'], [400, 404, 422]);
    }

    public function testLimiteDeDebitEtPlafondDePanneaux(): void
    {
        $this->panneau('IVC A 003');
        $corps = ['prenom' => 'Awa', 'nom' => 'Koné', 'email' => 'awa@exemple.ci', 'telephone' => '0700000000', 'consentement' => true, 'panneaux' => []];
        // plus de 50 panneaux : refusé
        self::assertSame(422, $this->api('POST', '/api/demande-devis/create', ['panneaux' => array_fill(0, 51, ['code' => 'IVC A 003'])] + $corps)['status']);
        // 5 demandes acceptées par fenêtre, la 6e est limitée
        $statuts = [];
        for ($i = 0; $i < 7; ++$i) {
            $statuts[] = $this->api('POST', '/api/demande-devis/create', $corps)['status'];
        }
        self::assertContains(429, $statuts, 'la limite de débit par IP doit s\'appliquer');
        self::assertSame(201, $statuts[0]);
    }

    /** Deux clients inscrits depuis le site : chacun n'accède qu'à son propre espace. */
    public function testChaqueClientNeVoitQueSesDonnees(): void
    {
        $this->panneau('IVC A 003');
        $f = (new \App\Entity\Face())->setCode('IVCA003-A')->setNumFace('1')->setPrix('100000')->setPanneau($this->em->getRepository(\App\Entity\Panneau::class)->findOneBy(['code' => 'IVC A 003']));
        $this->em->persist($f);
        $this->em->flush();
        $ids = [];
        foreach (['awa', 'koffi'] as $qui) {
            $this->http->setServerParameter('HTTP_AUTHORIZATION', '');
            $r = $this->api('POST', '/api/compte/inscription', ['prenom' => $qui, 'nom' => 'Test', 'email' => "$qui@exemple.ci", 'telephone' => '0700000000', 'password' => 'MotDePasse#2026', 'consentement' => true]);
            self::assertSame(201, $r['status'], $r['raw']);
            $ids[$qui] = $r['json']['data']['clientId'];
        }
        // Awa se connecte : sa fiche oui, celle de Koffi non (lecture et modification)
        $this->connecter('awa@exemple.ci', ['ROLE_USER'], 'CLIENT');
        self::assertSame(200, $this->api('GET', '/api/client/get/one/'.$ids['awa'])['status']);
        self::assertSame(403, $this->api('GET', '/api/client/get/one/'.$ids['koffi'])['status']);
        self::assertSame(403, $this->api('POST', '/api/client/update/'.$ids['koffi'], ['nom' => 'Pirate'])['status']);
        $maj = $this->api('POST', '/api/client/update/'.$ids['awa'], ['nom' => 'Koné']);
        self::assertSame(200, $maj['status'], substr(strip_tags($maj['raw']), 0, 600));
        // elle ne peut pas créer une 2e fiche ni rattacher un autre compte
        self::assertSame(409, $this->api('POST', '/api/client/create', ['nom' => 'X', 'prenoms' => 'Y', 'contact' => '1', 'email' => 'x@y.ci'])['status']);
        // commande : toujours pour elle-même, même si le corps désigne Koffi
        $cmd = $this->api('POST', '/api/commande/create', ['client' => $ids['koffi'], 'impressionVisuelle' => 'sans', 'dateDebut' => (new \DateTimeImmutable('+10 days'))->format('Y-m-d'), 'dateFin' => (new \DateTimeImmutable('+40 days'))->format('Y-m-d'), 'lignes' => [['face' => 'IVCA003-A']]]);
        self::assertSame(200, $cmd['status'], $cmd['raw']);
        $commandeId = ($cmd['json']['data'] ?? $cmd['json'])['id'];
        self::assertSame(200, $this->api('GET', '/api/commande/get/one/'.$commandeId)['status']);
        self::assertSame(200, $this->api('GET', '/api/customer/liste/commande/'.$ids['awa'])['status']);
        self::assertSame(403, $this->api('GET', '/api/customer/liste/commande/'.$ids['koffi'])['status']);
        self::assertSame(422, $this->api('POST', '/api/commande/create', ['impressionVisuelle' => 'sans', 'dateDebut' => '2027-01-01', 'dateFin' => '2027-02-01', 'lignes' => [['face' => 'INCONNUE']]])['status']);
        // Koffi ne voit pas la commande d'Awa et ne peut pas la valider
        $this->connecter('koffi@exemple.ci', ['ROLE_USER'], 'CLIENT');
        self::assertSame(403, $this->api('GET', '/api/commande/get/one/'.$commandeId)['status']);
        self::assertSame(403, $this->api('POST', '/api/validation/commande', ['commandeId' => $commandeId, 'etat' => 'devis_attente'])['status']);
        // l'équipe voit tout
        $this->connecter('com@test.ci', ['ROLE_COMMERCIAL'], 'ADMIN');
        self::assertSame(200, $this->api('GET', '/api/commande/get/one/'.$commandeId)['status']);
        self::assertSame(200, $this->api('GET', '/api/client/get/one/'.$ids['koffi'])['status']);
    }

    public function testReglesDeLaDemandeDeDevis(): void
    {
        $this->panneau('IVC A 003');
        $base = ['prenom' => 'Awa', 'nom' => 'Koné', 'email' => 'awa@exemple.ci', 'telephone' => '0700000000', 'consentement' => true, 'panneaux' => []];
        self::assertSame(422, $this->api('POST', '/api/demande-devis/create', ['dateDebutSouhaitee' => '2020-01-01'] + $base)['status'], 'date passée');
        self::assertSame(422, $this->api('POST', '/api/demande-devis/create', ['dureeMois' => 5] + $base)['status'], 'durée hors 1/2/3/6/12');
        self::assertSame(201, $this->api('POST', '/api/demande-devis/create', ['dureeMois' => null, 'dateDebutSouhaitee' => null] + $base)['status'], 'durée « à définir »');
        // connecté : la demande est rattachée au client même si l'e-mail saisi est différent, et apparaît dans « Mes demandes »
        $this->http->setServerParameter('HTTP_AUTHORIZATION', '');
        $ins = $this->api('POST', '/api/compte/inscription', ['prenom' => 'Koffi', 'nom' => 'Yao', 'email' => 'koffi@exemple.ci', 'telephone' => '0700000001', 'password' => 'MotDePasse#2026', 'consentement' => true]);
        self::assertSame(201, $ins['status']);
        $this->connecter('koffi@exemple.ci', ['ROLE_USER'], 'CLIENT');
        $r = $this->api('POST', '/api/demande-devis/create', ['email' => 'autre-adresse@exemple.ci', 'client' => 999999] + $base);
        self::assertSame(201, $r['status'], $r['raw']);
        $mine = $this->api('GET', '/api/demande-devis/mine')['json']['data'];
        self::assertContains($r['json']['data']['id'], array_column($mine, 'id'));
    }

    /** @param list<string> $roles */
    private function connecter(string $email, array $roles, string $type, bool $creer = true): void
    {
        $repo = $this->em->getRepository(User::class);
        $u = $repo->findOneBy(['email' => $email]);
        if (!$u) {
            $u = (new User())->setEmail($email)->setRoles($roles)->setTypeUser($type);
            $u->setPassword('x');
            $this->em->persist($u);
            $this->em->flush();
        }
        $this->http->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.static::getContainer()->get(JWTTokenManagerInterface::class)->create($u));
    }
}
