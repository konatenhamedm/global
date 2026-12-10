<?php


namespace App\Events;

use App\Entity\Admin;
use App\Entity\Client;
use App\Entity\User;
use App\Repository\UserRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;

class AuthenticationSuccessListener
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function onAuthenticationSuccessResponse(AuthenticationSuccessEvent $event): void
    {
        $data = $event->getData();
        $user = $event->getUser();

        if ($user instanceof User) {
            $userData = $this->userRepository->find($user->getId()) ?? $user;
            $personne = $userData->getPersonne();
            $isAdmin = $userData->getTypeUser() === 'ADMIN'
                || in_array('ROLE_ADMIN', $userData->getRoles(), true)
                || $personne instanceof Admin;

            $username = $user->getEmail();
            if (!$isAdmin && $personne instanceof Client) {
                $fullName = trim(((string) $personne->getNom()) . ' ' . ((string) $personne->getPrenoms()));
                $username = $fullName !== '' ? $fullName : ($personne->getDenomination() ?: $user->getEmail());
            }

            $fonction = null;
            if ($isAdmin && $personne instanceof Admin) {
                $fonction = $personne->getFonction()?->getLibelle();
            }

            $data['data'] = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'username' => $username,
                'fonction' => $fonction,
                'client' => $isAdmin ? null : ($personne ? $personne->getId() : null),
                'typeUser' => $isAdmin ? 'ADMIN' : 'CLIENT',
            ];

            $event->setData($data);
        }
    }
}
