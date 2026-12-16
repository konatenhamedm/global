<?php

namespace App\Gestion\Application\Equipe;

use App\Gestion\Application\Port\AnnuaireEquipe;
use App\Gestion\Domain\Exception\DomainException;

/** Rôles du backoffice : direction (tout) · commercial (ventes, propositions) · opération (impressions, poses). */
final class GererEquipe
{
    public const ROLES = ['ROLE_DIRECTION' => 'Direction', 'ROLE_COMMERCIAL' => 'Commercial', 'ROLE_OPERATION' => 'Opération'];

    public function __construct(private readonly AnnuaireEquipe $annuaire)
    {
    }

    public function lister(): array
    {
        return $this->annuaire->lister();
    }

    public function creer(string $email, string $nom, string $prenoms, string $motDePasse, string $role): array
    {
        $this->verifier($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL), 'Adresse e-mail invalide.');
        $this->verifier(trim($nom) !== '', 'Le nom est obligatoire.');
        $this->verifierMotDePasse($motDePasse);
        $this->verifierRole($role);

        return $this->annuaire->creer(mb_strtolower(trim($email)), trim($nom), trim($prenoms), $motDePasse, $role);
    }

    public function changerRole(int $userId, string $role, int $acteurId): void
    {
        $this->verifierRole($role);
        $this->verifier($userId !== $acteurId, 'Vous ne pouvez pas modifier votre propre rôle.');
        $this->annuaire->changerRole($userId, $role);
    }

    public function reinitialiserMotDePasse(int $userId, string $motDePasse): void
    {
        $this->verifierMotDePasse($motDePasse);
        $this->annuaire->reinitialiserMotDePasse($userId, $motDePasse);
    }

    private function verifierRole(string $role): void
    {
        $this->verifier(isset(self::ROLES[$role]), 'Rôle inconnu.');
    }

    private function verifierMotDePasse(string $mdp): void
    {
        $this->verifier(strlen($mdp) >= 8, 'Le mot de passe doit contenir au moins 8 caractères.');
    }

    private function verifier(mixed $ok, string $message): void
    {
        if (!$ok) {
            throw new DomainException($message, 'validation');
        }
    }
}
