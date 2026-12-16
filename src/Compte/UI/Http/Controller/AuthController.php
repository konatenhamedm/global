<?php

namespace App\Compte\UI\Http\Controller;

use App\Shared\UI\Http\ApiController;
use App\Entity\Client;
use App\Entity\PasswordResetToken;
use App\Entity\TypeClient;
use App\Entity\User;
use App\Repository\ClientRepository;
use App\Repository\DemandeDevisRepository;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\TypeClientRepository;
use App\Repository\UserRepository;
use App\Service\SendMailService;
use OpenApi\Attributes as OA;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends ApiController
{
    #[Route('/api/compte/inscription', methods: ['POST'])]
    #[OA\Post(
        summary: "Inscription client en un seul appel (utilisateur + fiche client)",
        description: "Crée dans une transaction unique le compte utilisateur (typeUser = CLIENT) ainsi que sa fiche client particulier, rattache les demandes de devis éventuelles associées à son adresse e-mail et horodate le consentement RGPD.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['prenom', 'nom', 'email', 'telephone', 'password', 'consentement'],
                properties: [
                    new OA\Property(property: "prenom", type: "string", example: "Awa"),
                    new OA\Property(property: "nom", type: "string", example: "Koné"),
                    new OA\Property(property: "entreprise", type: "string", nullable: true, example: "Société X"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "awa@exemple.ci"),
                    new OA\Property(property: "telephone", type: "string", example: "+225 07 00 00 00 00"),
                    new OA\Property(property: "password", type: "string", format: "password", minLength: 8, example: "motdepasse123"),
                    new OA\Property(property: "consentement", type: "boolean", example: true),
                ],
                type: "object"
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Compte et fiche client créés avec succès",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "userId", type: "integer", example: 15),
                                new OA\Property(property: "clientId", type: "integer", example: 12),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 409, description: "Un compte existe déjà avec cette adresse e-mail"),
            new OA\Response(response: 422, description: "Données invalides"),
        ]
    )]
    #[OA\Tag(name: 'authentification')]
    public function inscription(
        Request $request,
        UserRepository $userRepository,
        ClientRepository $clientRepository,
        TypeClientRepository $typeClientRepository,
        DemandeDevisRepository $demandeDevisRepository,
        SendMailService $sendMailService,
        LoggerInterface $logger
    ): JsonResponse {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return new JsonResponse(['code' => 422, 'message' => 'Le corps de la requête JSON est invalide.'], 422);
        }

        if (($payload['consentement'] ?? null) !== true) {
            return new JsonResponse(['code' => 422, 'message' => 'Vous devez accepter le traitement de vos données personnelles.'], 422);
        }

        $prenom = trim((string) ($payload['prenom'] ?? ''));
        if ($prenom === '' || mb_strlen($prenom) > 100) {
            return new JsonResponse(['code' => 422, 'message' => 'Le prénom est obligatoire (1 à 100 caractères).'], 422);
        }

        $nom = trim((string) ($payload['nom'] ?? ''));
        if ($nom === '' || mb_strlen($nom) > 100) {
            return new JsonResponse(['code' => 422, 'message' => 'Le nom est obligatoire (1 à 100 caractères).'], 422);
        }

        $entreprise = isset($payload['entreprise']) && $payload['entreprise'] !== null
            ? trim((string) $payload['entreprise'])
            : null;
        if ($entreprise !== null && mb_strlen($entreprise) > 150) {
            return new JsonResponse(['code' => 422, 'message' => "Le nom de l'entreprise ne doit pas dépasser 150 caractères."], 422);
        }

        $email = trim((string) ($payload['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            return new JsonResponse(['code' => 422, 'message' => 'Veuillez saisir une adresse e-mail valide.'], 422);
        }

        $telephone = trim((string) ($payload['telephone'] ?? ''));
        if ($telephone === '' || mb_strlen($telephone) > 30) {
            return new JsonResponse(['code' => 422, 'message' => 'Veuillez saisir un numéro de téléphone valide (30 caractères maximum).'], 422);
        }

        $password = (string) ($payload['password'] ?? '');
        if (mb_strlen($password) < 8) {
            return new JsonResponse(['code' => 422, 'message' => 'Le mot de passe doit contenir au moins 8 caractères.'], 422);
        }

        if ($userRepository->findOneByEmailInsensitive($email) !== null) {
            return new JsonResponse([
                'code' => 409,
                'message' => 'Un compte existe déjà avec cette adresse e-mail.',
            ], 409);
        }

        $now = new \DateTimeImmutable();

        /** @var array{user: User, client: Client} $created */
        $created = $this->em->wrapInTransaction(function () use (
            $prenom,
            $nom,
            $entreprise,
            $email,
            $telephone,
            $password,
            $now,
            $clientRepository,
            $typeClientRepository,
            $demandeDevisRepository
        ): array {
            $typeIndividual = $typeClientRepository->findOneBy(['code' => 'individual']);
            if ($typeIndividual === null) {
                $typeIndividual = new TypeClient();
                $typeIndividual->setCode('individual');
                $typeIndividual->setLibelle('Particulier');
                $this->em->persist($typeIndividual);
            }

            $user = new User();
            $user->setEmail($email);
            $user->setRoles(['ROLE_USER']);
            $user->setTypeUser('CLIENT');
            $user->setConsentementAt($now);
            $user->setPassword($this->hasher->hashPassword($user, $password));

            // Réutiliser une éventuelle fiche client créée sans compte utilisateur (ex. conversion devis)
            $existingClient = $clientRepository->findOneByEmailInsensitive($email);
            if ($existingClient !== null && $existingClient->getUser() === null) {
                $client = $existingClient;
            } else {
                $client = new Client();
            }

            if ($client->getTypeClient() === null) {
                $client->setTypeClient($typeIndividual);
            }
            $client->setNom($nom);
            $client->setPrenoms($prenom);
            $client->setContact($telephone);
            $client->setEmail($email);
            $client->setEntreprise($entreprise);
            $client->setConsentementAt($now);

            $user->setPersonne($client);

            $this->em->persist($client);
            $this->em->persist($user);
            $this->em->flush();

            $demandeDevisRepository->attachOrphanDemandsToClient($email, $client);
            $this->em->flush();

            return ['user' => $user, 'client' => $client];
        });

        $fromAddress = $_ENV['MAILER_FROM'] ?? $_SERVER['MAILER_FROM'] ?? 'no-reply@globaloutdoor.ci';
        try {
            $sendMailService->send(
                $fromAddress,
                $email,
                'Bienvenue sur GLOBAL OUTDOOR',
                'content_mail',
                ['info_user' => ['login' => $email]]
            );
        } catch (\Throwable $e) {
            $logger->warning('Échec envoi e-mail bienvenue inscription : ' . $e->getMessage());
        }

        return new JsonResponse([
            'data' => [
                'userId' => $created['user']->getId(),
                'clientId' => $created['client']->getId(),
            ],
        ], 201);
    }

    #[Route('/api/compte/mot-de-passe/demande', methods: ['POST'])]
    #[OA\Post(
        summary: "Demander la réinitialisation du mot de passe",
        description: "Envoie un lien à usage unique valable 1 heure si un compte correspond à l'adresse e-mail. Répond toujours 200 pour ne pas révéler l'existence d'un compte.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email'],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "awa@exemple.ci"),
                ],
                type: "object"
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Demande prise en compte"),
        ]
    )]
    #[OA\Tag(name: 'authentification')]
    public function demanderMotDePasse(
        Request $request,
        UserRepository $userRepository,
        PasswordResetTokenRepository $resetTokenRepository,
        SendMailService $sendMailService,
        LoggerInterface $logger
    ): JsonResponse {
        $payload = json_decode($request->getContent(), true);
        $email = is_array($payload) ? trim((string) ($payload['email'] ?? '')) : '';

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = $userRepository->findOneByEmailInsensitive($email);
            if ($user instanceof User) {
                $resetTokenRepository->invalidateUnusedForUser($user);

                $rawToken = bin2hex(random_bytes(32));
                $resetToken = new PasswordResetToken();
                $resetToken->setUser($user);
                $resetToken->setTokenHash(hash('sha256', $rawToken));
                $resetToken->setExpiresAt(new \DateTimeImmutable('+1 hour'));
                $resetToken->setIp($request->getClientIp());

                $resetTokenRepository->add($resetToken, true);

                $frontendBase = rtrim($_ENV['FRONTEND_URL'] ?? $_SERVER['FRONTEND_URL'] ?? 'https://go.globaloutdoor.ci', '/');
                $resetUrl = $frontendBase . '/reinitialiser-mot-de-passe?token=' . urlencode($rawToken);
                $fromAddress = $_ENV['MAILER_FROM'] ?? $_SERVER['MAILER_FROM'] ?? 'no-reply@globaloutdoor.ci';

                try {
                    $sendMailService->send(
                        $fromAddress,
                        $user->getEmail(),
                        'GLOBAL OUTDOOR — Réinitialisation de votre mot de passe',
                        'mot_de_passe_oublie',
                        [
                            'email' => $user->getEmail(),
                            'url' => $resetUrl,
                        ]
                    );
                } catch (\Throwable $e) {
                    $logger->error('Échec envoi e-mail mot de passe oublié : ' . $e->getMessage());
                }
            }
        }

        return new JsonResponse([
            'data' => ['sent' => true],
            'message' => 'Si un compte existe avec cette adresse e-mail, un lien de réinitialisation a été envoyé.',
        ], 200);
    }

    #[Route('/api/compte/mot-de-passe/reinitialiser', methods: ['POST'])]
    #[OA\Post(
        summary: "Réinitialiser le mot de passe avec un jeton à usage unique",
        description: "Valide le jeton reçu par e-mail (valable 1 heure, usage unique) et met à jour le mot de passe.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['token', 'password'],
                properties: [
                    new OA\Property(property: "token", type: "string", example: "a3f0..."),
                    new OA\Property(property: "password", type: "string", format: "password", minLength: 8, example: "NouveauMotDePasse123"),
                ],
                type: "object"
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Mot de passe réinitialisé"),
            new OA\Response(response: 422, description: "Lien invalide/expiré ou mot de passe trop court"),
        ]
    )]
    #[OA\Tag(name: 'authentification')]
    public function reinitialiserMotDePasse(
        Request $request,
        PasswordResetTokenRepository $resetTokenRepository
    ): JsonResponse {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return new JsonResponse(['code' => 422, 'message' => 'Le corps de la requête JSON est invalide.'], 422);
        }

        $rawToken = trim((string) ($payload['token'] ?? ''));
        $password = (string) ($payload['password'] ?? '');

        if ($rawToken === '') {
            return new JsonResponse(['code' => 422, 'message' => 'Le jeton de réinitialisation est manquant.'], 422);
        }
        if (mb_strlen($password) < 8) {
            return new JsonResponse(['code' => 422, 'message' => 'Le mot de passe doit contenir au moins 8 caractères.'], 422);
        }

        $resetToken = $resetTokenRepository->findValidByRawToken($rawToken);
        if ($resetToken === null || $resetToken->getUser() === null) {
            return new JsonResponse([
                'code' => 422,
                'message' => 'Ce lien de réinitialisation est invalide ou a expiré.',
            ], 422);
        }

        $user = $resetToken->getUser();
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $resetTokenRepository->invalidateUnusedForUser($user);
        $resetToken->setUsedAt(new \DateTimeImmutable());

        $this->em->flush();

        return new JsonResponse([
            'data' => ['reset' => true],
            'message' => 'Votre mot de passe a été réinitialisé avec succès.',
        ], 200);
    }

    #[Route('/api/compte/user/creation', methods: ['POST'])]
    #[OA\Post(
        summary: "Créer un compte utilisateur client (mode de secours)",
        description: "Crée un nouveau compte utilisateur avec le rôle ROLE_USER et envoie un email de confirmation.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "client@example.com"),
                    new OA\Property(property: "password", type: "string", format: "password", minLength: 6, example: "motdepasse123"),
                ],
                type: "object"
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Compte créé avec succès"),
            new OA\Response(response: 400, description: "Données invalides"),
        ]
    )]
    #[OA\Tag(name: 'authentification')]
    public function create(
        Request $request,
        SendMailService $sendMailService,
        UserRepository $userRepository,
        LoggerInterface $logger
    ): Response {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            $data = $request->request->all();
        }

        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        if ($email === '' || $password === '') {
            return $this->respondBadRequest(['Email et mot de passe sont obligatoires.']);
        }

        $user = new User();
        $user->setEmail($email);
        $user->setRoles(['ROLE_USER']);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $user->setTypeUser('CLIENT');

        $errorResponse = $this->errorResponse($user);
        if ($errorResponse !== null) {
            return $errorResponse;
        }

        $userRepository->add($user, true);

        $fromAddress = $_ENV['MAILER_FROM'] ?? $_SERVER['MAILER_FROM'] ?? 'tester@myonmci.ci';
        try {
            $sendMailService->send(
                $fromAddress,
                $email,
                'Informations',
                'content_mail',
                ['info_user' => ['login' => $email]]
            );
        } catch (\Throwable $e) {
            $logger->warning('Échec envoi e-mail création utilisateur : ' . $e->getMessage());
        }

        return $this->responseData($user, 'group1', ['Content-Type' => 'application/json']);
    }

    #[Route('/api/login_check', name: 'api_login_check', methods: ['POST'])]
    #[OA\Post(
        summary: "Connexion utilisateur client (JWT)",
        description: "Génère un token JWT pour les utilisateurs clients.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['username', 'password'],
                properties: [
                    new OA\Property(property: "username", type: "string", format: "email", example: "client@example.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "motdepasse123"),
                ],
                type: "object"
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Connexion réussie — retourne un token JWT"),
            new OA\Response(response: 401, description: "Identifiants invalides"),
        ]
    )]
    #[OA\Tag(name: 'authentification')]
    public function loginUser(Request $request): JsonResponse
    {
        return new JsonResponse(['message' => 'Cette route est gérée par LexikJWTAuthenticationBundle'], 200);
    }

    #[Route('/api/auth/send_mail', name: 'api_auth_send_mail', methods: ['POST', 'GET'])]
    public function sendMail(Request $request, SendMailService $sendMailService): JsonResponse
    {
        $info_user = [
            'login' => 'konatenhamed@gmail.com',
            'password' => 'eeeee',
        ];

        $sendMailService->send(
            'tester@myonmci.ci',
            'konatenhamed@gmail.com',
            'Informations',
            'content_mail',
            compact('info_user')
        );

        return new JsonResponse(['message' => 'Cette route est gérée par LexikJWTAuthenticationBundle'], 200);
    }

    #[Route('/api/auth/login_check', name: 'api_auth_login_check', methods: ['POST'])]
    #[OA\Post(
        summary: "Connexion administrateur ou client (JWT)",
        description: "Génère un token JWT et retourne data.client pour un compte client.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['username', 'password'],
                properties: [
                    new OA\Property(property: "username", type: "string", format: "email", example: "admin@example.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "adminpass123"),
                ],
                type: "object"
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Connexion réussie — retourne un token JWT"),
            new OA\Response(response: 401, description: "Identifiants invalides"),
        ]
    )]
    #[OA\Tag(name: 'authentification')]
    public function loginAdmin(Request $request): JsonResponse
    {
        return new JsonResponse(['message' => 'Cette route est gérée par LexikJWTAuthenticationBundle'], 200);
    }
}
