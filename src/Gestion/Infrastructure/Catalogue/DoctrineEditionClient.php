<?php

namespace App\Gestion\Infrastructure\Catalogue;

use App\Entity\Client;
use App\Gestion\Application\Port\EditionClient;
use App\Gestion\Domain\Exception\NotFoundException;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineEditionClient implements EditionClient
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function creer(array $d): int
    {
        $c = new Client();
        $this->remplir($c, $d);
        $this->em->persist($c);
        $this->em->flush();

        return (int) $c->getId();
    }

    public function modifier(int $clientId, array $d): void
    {
        $c = $this->em->find(Client::class, $clientId) ?? throw NotFoundException::of('Client', $clientId);
        $this->remplir($c, $d);
        $this->em->flush();
    }

    private function remplir(Client $c, array $d): void
    {
        $c->setEntreprise($d['entreprise']);
        $c->setNom($d['contact'] ?: null);
        $c->setEmail($d['email'] ?: null);
        $c->setContact($d['telephone'] ?: null);
        $c->setAdresse($d['adresse'] ?: null);
    }
}
