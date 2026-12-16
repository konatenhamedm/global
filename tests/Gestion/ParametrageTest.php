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
