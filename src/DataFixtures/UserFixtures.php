<?php

namespace App\DataFixtures;

use App\Entity\Admin;
use App\Entity\Civilite;
use App\Entity\Fonction;
use App\Entity\Genre;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Comptes de test du backoffice, un par rôle (mot de passe commun : MOT_DE_PASSE, ou la variable d'environnement DEMO_PASSWORD si elle est définie — cas du serveur).
 *   super admin  ROLE_ADMIN       tout, y compris l'administration technique
 *   direction    ROLE_DIRECTION   tout le backoffice (rentabilité, équipe, import…)
 *   commercial   ROLE_COMMERCIAL  contrats, propositions, proformas, ventes
 *   opération    ROLE_OPERATION   impressions, poses, photos, rapports de pose
 */
final class UserFixtures extends Fixture implements DependentFixtureInterface
{
    public const MOT_DE_PASSE = 'Global@2026';
    public const REFERENCE_PREFIXE = 'user-';

    /** @var array<string, array{email:string, nom:string, prenoms:string, role:string}> */
    public const COMPTES = [
        'superadmin' => ['email' => 'superadmin@global-outdoor.ci', 'nom' => 'KONATE', 'prenoms' => 'Super Admin', 'role' => 'ROLE_ADMIN'],
        'direction' => ['email' => 'direction@global-outdoor.ci', 'nom' => 'KOUAME', 'prenoms' => 'Claire', 'role' => 'ROLE_DIRECTION'],
        'commercial' => ['email' => 'commercial@global-outdoor.ci', 'nom' => 'TRAORE', 'prenoms' => 'Awa', 'role' => 'ROLE_COMMERCIAL'],
        'operation' => ['email' => 'operation@global-outdoor.ci', 'nom' => 'YAO', 'prenoms' => 'Serge', 'role' => 'ROLE_OPERATION'],
    ];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function getDependencies(): array
    {
        return [ReferentielFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::COMPTES as $cle => $c) {
            $personne = (new Admin())->setNom($c['nom'])->setPrenoms($c['prenoms']);
            $personne->setContact('0700000000');
            $personne->setCivilite($this->getReference(ReferentielFixtures::REF_CIVILITE, Civilite::class));
            $personne->setFonction($this->getReference(ReferentielFixtures::REF_FONCTION, Fonction::class));
            $personne->setGenre($this->getReference(ReferentielFixtures::REF_GENRE, Genre::class));
            $personne->setCreatedAtValue(new \DateTime());
            $personne->setUpdatedAt(new \DateTime());
            $manager->persist($personne);

            $user = (new User())->setEmail($c['email'])->setTypeUser(User::TYPE['ADMIN'])->setRoles([$c['role']])->setPersonne($personne);
            $user->setPassword($this->hasher->hashPassword($user, getenv('DEMO_PASSWORD') ?: self::MOT_DE_PASSE));
            $manager->persist($user);
            $this->addReference(self::REFERENCE_PREFIXE.$cle, $user);
        }
        $manager->flush();
    }
}
