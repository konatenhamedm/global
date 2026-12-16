<?php

namespace App\Tests\Gestion;

use App\Entity\Client;
use App\Entity\Panneau;
use App\Entity\User;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests d'intégration du backoffice sur une base SQLite jetable.
 * Garde-fou : ne s'exécute JAMAIS sur une autre plateforme (MySQL/PostgreSQL de dev ou de prod).
 * Lancer avec : DATABASE_URL="sqlite:///%kernel.project_dir%/var/gestion_it.db" vendor/bin/phpunit tests/Gestion
 */
abstract class GestionWebTestCase extends WebTestCase
{
    protected KernelBrowser $http;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->http = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        if (!$this->em->getConnection()->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->markTestSkipped('Tests d\'intégration : DATABASE_URL doit pointer vers SQLite.');
        }
        $tool = new SchemaTool($this->em);
        $meta = $this->em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($meta);
        $tool->createSchema($meta);
        foreach (['GRAND_FORMAT', '4X3', 'AEROPORT'] as $i => $code) {
            $this->em->getConnection()->insert('gestion_reseau', ['code' => $code, 'libelle' => ['GRAND_FORMAT' => 'Grands formats', '4X3' => '4x3 (intérieur du pays)', 'AEROPORT' => 'Aéroports'][$code], 'ordre' => $i, 'actif' => 1]);
        }
    }

    protected function client(string $nom = 'ARKKANGEL'): Client
    {
        $c = (new Client())->setNom($nom)->setDenomination($nom)->setEmail(strtolower($nom).'@test.ci');
        $c->setContact('0102030405');
        $this->em->persist($c);
        $this->em->flush();

        return $c;
    }

    protected function panneau(string $code, float $tarif = 80000, float $surface = 12.0): Panneau
    {
        $p = (new Panneau())->setCode($code)->setCommune('Bouaké')->setActif(true)->setTarifMensuel($tarif);
        $p->setSurface($surface);
        $this->em->persist($p);
        $this->em->flush();

        return $p;
    }

    /** @param list<string> $roles */
    protected function authentifier(array $roles, string $email = 'staff@test.ci'): void
    {
        $u = (new User())->setEmail($email)->setRoles($roles)->setTypeUser('ADMIN');
        $u->setPassword('x');
        $this->em->persist($u);
        $this->em->flush();
        $jwt = static::getContainer()->get(JWTTokenManagerInterface::class)->create($u);
        $this->http->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.$jwt);
    }

    /** @return array<string,mixed> */
    protected function api(string $methode, string $uri, array $json = [], array $files = [], array $form = []): array
    {
        if ($files || $form) {
            $this->http->request($methode, $uri, $form, $files);
        } else {
            $this->http->request($methode, $uri, [], [], ['CONTENT_TYPE' => 'application/json'], $json ? json_encode($json) : null);
        }
        $body = $this->http->getResponse()->getContent();

        return ['status' => $this->http->getResponse()->getStatusCode(), 'json' => json_decode((string) $body, true), 'raw' => $body];
    }
}
