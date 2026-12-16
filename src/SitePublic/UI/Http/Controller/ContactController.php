<?php

namespace App\SitePublic\UI\Http\Controller;

use App\Shared\UI\Http\ApiController;
use App\Entity\Admin;
use App\Entity\Client;
use App\Entity\MessageContact;
use App\Entity\User;
use App\Repository\ClientRepository;
use App\Repository\MessageContactRepository;
use App\Service\SendMailService;
use OpenApi\Attributes as OA;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/contact')]
class ContactController extends ApiController
{
    private const RATE_LIMIT_MAX = 5;
    private const RATE_LIMIT_WINDOW_MINUTES = 10;

    #[Route('/create', methods: ['POST'])]
    #[OA\Post(
        summary: "Envoyer un message via le formulaire de contact",
        description: "Endpoint public enregistrant le message en base (table message_contact) et envoyant une notification e-mail au service concerné (COMMERCIAL -> sales@globaloutdoor.ci, ASSISTANCE -> ops@globaloutdoor.ci, AUTRE -> info@globaloutdoor.ci).",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['prenom', 'nom', 'email', 'message', 'consentement'],
                properties: [
                    new OA\Property(property: "prenom", type: "string", example: "Awa"),
                    new OA\Property(property: "nom", type: "string", example: "Koné"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "awa@exemple.ci"),
                    new OA\Property(property: "telephone", type: "string", nullable: true, example: "+225 07 00 00 00 00"),
                    new OA\Property(property: "objet", type: "string", enum: ['COMMERCIAL', 'ASSISTANCE', 'AUTRE'], example: "ASSISTANCE"),
                    new OA\Property(property: "objetLibelle", type: "string", nullable: true, example: "Assistance technique"),
                    new OA\Property(property: "message", type: "string", example: "Bonjour, j'ai besoin d'aide concernant mon espace client."),
                    new OA\Property(property: "consentement", type: "boolean", example: true),
                ]
            )
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Message de contact enregistré",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "data",
                    type: "object",
                    properties: [
                        new OA\Property(property: "id", type: "integer", example: 12),
                    ]
                ),
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Données invalides")]
    #[OA\Response(response: 429, description: "Trop de messages envoyés récemment")]
    #[OA\Tag(name: 'contact')]
    public function create(
        Request $request,
        MessageContactRepository $contactRepository,
        ClientRepository $clientRepository,
        SendMailService $sendMailService,
        LoggerInterface $logger
    ): JsonResponse {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->unprocessable("Le corps de la requête JSON est invalide.");
        }

        $ip = $request->getClientIp();
        if ($ip) {
            $since = new \DateTimeImmutable(sprintf('-%d minutes', self::RATE_LIMIT_WINDOW_MINUTES));
            if ($contactRepository->countRecentByIp($ip, $since) >= self::RATE_LIMIT_MAX) {
                return new JsonResponse([
                    'code' => 429,
                    'message' => 'Trop de messages envoyés récemment. Veuillez patienter quelques minutes avant de réessayer.',
                ], 429);
            }
        }

        if (($payload['consentement'] ?? null) !== true) {
            return $this->unprocessable("Vous devez accepter le traitement de vos données personnelles.");
        }

        $prenom = trim((string) ($payload['prenom'] ?? ''));
        if ($prenom === '' || mb_strlen($prenom) > 100) {
            return $this->unprocessable("Le prénom est obligatoire (1 à 100 caractères).");
        }

        $nom = trim((string) ($payload['nom'] ?? ''));
        if ($nom === '' || mb_strlen($nom) > 100) {
            return $this->unprocessable("Le nom est obligatoire (1 à 100 caractères).");
        }

        $email = trim((string) ($payload['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            return $this->unprocessable("Veuillez saisir une adresse e-mail valide.");
        }

        $telephone = isset($payload['telephone']) && $payload['telephone'] !== null
            ? trim((string) $payload['telephone'])
            : null;
        if ($telephone !== null && mb_strlen($telephone) > 30) {
            return $this->unprocessable("Le numéro de téléphone ne doit pas dépasser 30 caractères.");
        }

        $rawObjet = isset($payload['objet']) && trim((string) $payload['objet']) !== ''
            ? strtoupper(trim((string) $payload['objet']))
            : MessageContact::OBJET_AUTRE;
        if (!isset(MessageContact::OBJETS[$rawObjet])) {
            return $this->unprocessable("L'objet sélectionné est invalide.");
        }

        $objetConfig = MessageContact::OBJETS[$rawObjet];
        $objetLibelle = isset($payload['objetLibelle']) && trim((string) $payload['objetLibelle']) !== ''
            ? mb_substr(trim((string) $payload['objetLibelle']), 0, 150)
            : $objetConfig['libelle'];

        $message = trim((string) ($payload['message'] ?? ''));
        if ($message === '' || mb_strlen($message) > 5000) {
            return $this->unprocessable("Le message est obligatoire (5000 caractères maximum).");
        }

        $client = null;
        $user = $this->getUser();
        if ($user instanceof User) {
            if ($user->getPersonne() instanceof Client) {
                $client = $user->getPersonne();
            } elseif ($user->getTypeUser() === 'CLIENT' && $user->getEmail()) {
                $client = $clientRepository->findOneByEmailInsensitive($user->getEmail());
            }
        }

        $now = new \DateTimeImmutable();
        $contact = new MessageContact();
        $contact->setPrenom($prenom);
        $contact->setNom($nom);
        $contact->setEmail($email);
        $contact->setTelephone($telephone);
        $contact->setObjet($rawObjet);
        $contact->setObjetLibelle($objetLibelle);
        $contact->setMessage($message);
        $contact->setConsentementAt($now);
        $contact->setClient($client);
        $contact->setIp($ip);
        $contact->setCreatedAt($now);

        $contactRepository->add($contact, true);

        $fromAddress = $_ENV['MAILER_FROM'] ?? $_SERVER['MAILER_FROM'] ?? 'no-reply@globaloutdoor.ci';
        try {
            $sendMailService->send(
                $fromAddress,
                $objetConfig['email'],
                sprintf('[GLOBAL OUTDOOR - %s] Message de %s %s', $objetLibelle, $prenom, $nom),
                'contact_notification',
                ['contact' => $contact]
            );
        } catch (\Throwable $e) {
            $logger->error('Échec envoi e-mail de contact : ' . $e->getMessage());
        }

        return new JsonResponse([
            'data' => [
                'id' => $contact->getId(),
            ],
        ], 201);
    }

    #[Route('', methods: ['GET'])]
    #[Route('/', methods: ['GET'])]
    #[OA\Get(
        summary: "Lister les messages de contact (back-office admin)",
        description: "Retourne les messages reçus depuis le formulaire de contact, triés du plus récent au plus ancien."
    )]
    #[OA\Response(response: 200, description: "Liste des messages de contact")]
    #[OA\Tag(name: 'contact')]
    public function index(MessageContactRepository $contactRepository): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return new JsonResponse(['code' => 401, 'message' => 'Authentification requise.'], 401);
        }
        $isAdmin = $user->getTypeUser() === 'ADMIN'
            || in_array('ROLE_ADMIN', $user->getRoles(), true)
            || $user->getPersonne() instanceof Admin;
        if (!$isAdmin) {
            return new JsonResponse(['code' => 403, 'message' => 'Accès réservé aux administrateurs.'], 403);
        }

        $messages = $contactRepository->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC']);
        $data = array_map(static fn (MessageContact $m) => [
            'id' => $m->getId(),
            'prenom' => $m->getPrenom(),
            'nom' => $m->getNom(),
            'email' => $m->getEmail(),
            'telephone' => $m->getTelephone(),
            'objet' => $m->getObjet(),
            'objetLibelle' => $m->getObjetLibelle(),
            'message' => $m->getMessage(),
            'clientId' => $m->getClient()?->getId(),
            'consentementAt' => $m->getConsentementAt()->format(\DateTimeInterface::ATOM),
            'dateCreation' => $m->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ], $messages);

        return new JsonResponse([
            'code' => 200,
            'message' => $this->getMessage(),
            'data' => $data,
        ], 200);
    }

    private function unprocessable(string $message): JsonResponse
    {
        return new JsonResponse([
            'code' => 422,
            'message' => $message,
        ], 422);
    }
}
