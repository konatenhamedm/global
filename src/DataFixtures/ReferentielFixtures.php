<?php

namespace App\DataFixtures;

use App\Gestion\Infrastructure\Referentiel\ChargeurReferentiel;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectManager;

/** Données de référence (groupe « reference ») : délègue à ChargeurReferentiel, qui est aussi utilisable en production sans les fixtures. */
final class ReferentielFixtures extends Fixture implements FixtureGroupInterface
{
    public const REF_CIVILITE = 'default-civilite';
    public const REF_FONCTION = 'default-fonction';
    public const REF_GENRE = 'default-genre';

    public function __construct(private readonly ChargeurReferentiel $chargeur, private readonly EntityManagerInterface $em)
    {
    }

    public static function getGroups(): array
    {
        return ['reference'];
    }

    public function load(ObjectManager $manager): void
    {
        $r = $this->chargeur->charger($this->em);
        $this->addReference(self::REF_CIVILITE, $r['civilite']);
        $this->addReference(self::REF_FONCTION, $r['fonction']);
        $this->addReference(self::REF_GENRE, $r['genre']);
    }
}
