<?php

namespace App\Gestion\Infrastructure\Security;

use App\Entity\Admin;
use App\Entity\User;
use App\Gestion\Application\Equipe\GererEquipe;
use App\Gestion\Application\Port\AnnuaireEquipe;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Exception\NotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Adaptateur sur les comptes du site (entités User / Admin) pour le personnel du backoffice. */
final class DoctrineAnnuaireEquipe implements AnnuaireEquipe
{
    private const STAFF = ['ROLE_ADMIN', 'ROLE_DIRECTION', 'ROLE_COMMERCIAL', 'ROLE_OPERATION'];

    public function __construct(private readonly EntityManagerInterface $em, private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function lister(): array
    {
        $out = [];
        foreach ($this->em->getRepository(User::class)->findAll() as $u) {
            if (array_intersect(self::STAFF, $u->getRoles())) {
                $out[] = $this->vue($u);
            }
        }
        usort($out, fn ($a, $b) => strcmp($a['nom'], $b['nom']));

        return $out;
    }

    public function creer(string $email, string $nom, string $prenoms, string $motDePasse, string $role): array
    {
        if ($this->em->getRepository(User::class)->findOneBy(['email' => $email])) {
            throw new DomainException('Cette adresse e-mail est déjà utilisée.', 'email_pris');
        }
        $admin = (new Admin())->setNom($nom)->setPrenoms($prenoms !== '' ? $prenoms : '-');
        $admin->setContact('');
        $u = (new User())->setEmail($email)->setTypeUser(User::TYPE['ADMIN'])->setRoles([$role])->setPersonne($admin);
        $u->setPassword($this->hasher->hashPassword($u, $motDePasse));
        $this->em->persist($admin);
        $this->em->persist($u);
        $this->em->flush();

        return $this->vue($u);
    }

    public function changerRole(int $userId, string $role): void
    {
        $u = $this->user($userId);
        $u->setRoles([$role]);
        $this->em->flush();
    }

    public function reinitialiserMotDePasse(int $userId, string $motDePasse): void
    {
        $u = $this->user($userId);
        $u->setPassword($this->hasher->hashPassword($u, $motDePasse));
        $this->em->flush();
    }

    private function user(int $id): User
    {
        return $this->em->find(User::class, $id) ?? throw NotFoundException::of('Utilisateur', $id);
    }

    /** @return array{id:int,email:string,nom:string,role:string} */
    private function vue(User $u): array
    {
        $p = $u->getPersonne();
        $nom = $p instanceof Admin ? trim($p->getPrenoms().' '.$p->getNom()) : $u->getEmail();
        $roles = $u->getRoles();
        $role = in_array('ROLE_ADMIN', $roles, true) ? 'ROLE_DIRECTION' : (array_values(array_intersect(array_keys(GererEquipe::ROLES), $roles))[0] ?? 'ROLE_DIRECTION');

        return ['id' => (int) $u->getId(), 'email' => (string) $u->getEmail(), 'nom' => $nom, 'role' => $role];
    }
}
