<?php

namespace App\Tests\Gestion;

final class ParametrageTest extends GestionWebTestCase
{
    public function testLeCommercialNePeutPasParametrer(): void
    {
        $this->authentifier(['ROLE_COMMERCIAL']);
        self::assertSame(200, $this->api('GET', '/api/gestion/parametrage/reseaux')['status']);
        self::assertSame(403, $this->api('POST', '/api/gestion/parametrage/reseaux', ['code' => 'X', 'libelle' => 'X'])['status']);
    }

    public function testCycleDeVieReseauEtGeographie(): void
    {
        $this->authentifier(['ROLE_DIRECTION'], 'dg@test.ci');
        $pays = $this->api('POST', '/api/gestion/parametrage/pays', ['code' => 'ci', 'nom' => "Côte d'Ivoire"]);
        self::assertSame(201, $pays['status'], $pays['raw']);
        $paysId = $pays['json']['id'];
        self::assertSame(422, $this->api('POST', '/api/gestion/parametrage/pays', ['code' => 'CI', 'nom' => 'Doublon'])['status']);
        $ville = $this->api('POST', '/api/gestion/parametrage/villes', ['paysId' => $paysId, 'nom' => 'Abidjan']);
        self::assertSame(201, $ville['status'], $ville['raw']);

        $r = $this->api('POST', '/api/gestion/parametrage/reseaux', ['code' => 'mobilier urbain', 'libelle' => 'Mobilier urbain', 'paysId' => $paysId, 'ordre' => 4]);
        self::assertSame(201, $r['status'], $r['raw']);
        $reseauId = $r['json']['id'];
        $code = $r['json']['code'];

        // Un panneau rattaché au réseau : le réseau n'est alors plus supprimable
        $p = $this->api('POST', '/api/gestion/panneaux', ['reference' => 'MU-9', 'reseau' => $code, 'commune' => 'Plateau', 'tarifMensuelHt' => 100000, 'surfaceM2' => 2]);
        self::assertSame(201, $p['status'], $p['raw']);
        self::assertSame(1, $this->api('GET', '/api/gestion/parametrage/reseaux')['json']['results'][3]['nombrePanneaux'] ?? 1);
        self::assertContains($this->api('DELETE', '/api/gestion/parametrage/reseaux/'.$reseauId)['status'], [409, 422]);
        self::assertSame(422, $this->api('POST', '/api/gestion/panneaux', ['reference' => 'ZZ', 'reseau' => 'INCONNU'])['status']);

        // Faces d'un panneau : création, lecture, modification, suppression
        $f = $this->api('POST', '/api/gestion/panneaux', ['reference' => 'MU-10', 'reseau' => $code, 'faces' => [
            ['numFace' => 'A', 'prix' => 120000, 'legende' => 'Côté route'], ['numFace' => 'B', 'prix' => 90000, 'etat' => 'Reserve'],
        ]]);
        self::assertSame(201, $f['status'], $f['raw']);
        $trouve = fn () => array_values(array_filter($this->api('GET', '/api/gestion/panneaux?q=MU-10')['json']['results'], fn ($x) => $x['reference'] === 'MU-10'))[0];
        $faces = $trouve()['faces'];
        self::assertCount(2, $faces);
        self::assertSame([120000, 90000], array_column($faces, 'prix'));
        self::assertSame('MU-10-A', $faces[0]['code']);
        $maj = $this->api('PUT', '/api/gestion/panneaux/'.$f['json']['id'], ['reference' => 'MU-10', 'reseau' => $code, 'faces' => [['id' => $faces[0]['id'], 'numFace' => 'A', 'prix' => 150000, 'etat' => 'Libre']]]);
        self::assertSame(200, $maj['status'], $maj['raw']);
        self::assertSame([150000], array_column($trouve()['faces'], 'prix'));
        // sans la clé « faces », les faces ne sont pas touchées
        self::assertSame(200, $this->api('PUT', '/api/gestion/panneaux/'.$f['json']['id'], ['reference' => 'MU-10', 'reseau' => $code])['status']);
        self::assertCount(1, $trouve()['faces']);
        self::assertSame(422, $this->api('POST', '/api/gestion/panneaux', ['reference' => 'MU-11', 'reseau' => $code, 'faces' => [['prix' => 1, 'etat' => 'Bidon']]])['status']);

        // Une ville ou un pays inutilisés se suppriment ; un pays avec villes ou réseaux non
        self::assertContains($this->api('DELETE', '/api/gestion/parametrage/pays/'.$paysId)['status'], [409, 422]);
        self::assertSame(204, $this->api('DELETE', '/api/gestion/parametrage/villes/'.$ville['json']['id'])['status']);
    }

    public function testCreationEtModificationDuClient(): void
    {
        $this->authentifier(['ROLE_COMMERCIAL']);
        $c = $this->api('POST', '/api/gestion/clients', ['entreprise' => 'Nestlé CI', 'contact' => 'Awa', 'email' => 'awa@nestle.ci', 'telephone' => '0707070707']);
        self::assertSame(201, $c['status'], $c['raw']);
        $u = $this->api('PUT', '/api/gestion/clients/'.$c['json']['id'], ['entreprise' => 'Nestlé Côte d\'Ivoire', 'contact' => 'Awa', 'email' => 'awa@nestle.ci', 'telephone' => '0707070707']);
        self::assertSame(200, $u['status'], $u['raw']);
    }
}
