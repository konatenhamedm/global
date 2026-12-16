<?php

namespace App\SitePublic\UI\Http\Controller;

use App\Shared\UI\Http\ApiController;
use App\Entity\Admin;
use App\Entity\AvecImpression;
use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\DemandeDevis;
use App\Entity\DemandeDevisHistorique;
use App\Entity\DemandeDevisLigne;
use App\Entity\Face;
use App\Entity\Ligne;
use App\Entity\Panneau;
use App\Entity\SansImpression;
use App\Entity\TypeClient;
use App\Entity\User;
use App\Repository\AvecImpressionRepository;
use App\Repository\ClientRepository;
use App\Repository\CommandeRepository;
use App\Repository\DemandeDevisRepository;
use App\Repository\FaceRepository;
use App\Repository\LigneRepository;
use App\Repository\PanneauRepository;
use App\Repository\SansImpressionRepository;
use App\Repository\TypeClientRepository;
use App\Service\SendMailService;
use OpenApi\Attributes as OA;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/demande-devis')]
class DemandeDevisController extends ApiController
{
    private const RATE_LIMIT_MAX = 5;
    private const RATE_LIMIT_WINDOW_MINUTES = 10;
    private const MAX_PANNEAUX = 50;

    #[Route('/create', methods: ['POST'])]
    #[OA\Post(
        summary: "Créer une demande de devis (public ou client connecté)",
        description: "Permet à un visiteur ou à un client connecté d'envoyer une demande de devis avec ou sans sélection de panneaux. Si un JWT client est présent, la demande est rattachée au client.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['prenom', 'nom', 'email', 'telephone', 'consentement'],
                properties: [
                    new OA\Property(property: "prenom", type: "string", example: "Awa"),
                    new OA\Property(property: "nom", type: "string", example: "Koné"),
                    new OA\Property(property: "entreprise", type: "string", nullable: true, example: "Société X"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "awa@exemple.ci"),
                    new OA\Property(property: "telephone", type: "string", example: "+225 07 00 00 00 00"),
                    new OA\Property(property: "dateDebutSouhaitee", type: "string", format: "date", nullable: true, example: "2027-01-15"),
                    new OA\Property(property: "dureeMois", type: "integer", nullable: true, enum: [1, 2, 3, 6, 12], example: 3),
                    new OA\Property(property: "dureeLibelle", type: "string", nullable: true, example: "3 mois"),
                    new OA\Property(property: "message", type: "string", nullable: true, example: "Lancement produit en février"),
                    new OA\Property(property: "consentement", type: "boolean", example: true),
                    new OA\Property(
                        property: "panneaux",
                        type: "array",
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: "code", type: "string", example: "IVC A 003"),
                                new OA\Property(property: "faces", type: "array", items: new OA\Items(type: "string"), example: ["IVCA003-A", "IVCA003-B"]),
                            ]
                        )
                    ),
                    new OA\Property(property: "source", type: "string", example: "site"),
                ]
            )
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Demande de devis enregistrée",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "data",
                    type: "object",
                    properties: [
                        new OA\Property(property: "id", type: "integer", example: 42),
                        new OA\Property(property: "numero", type: "string", example: "GO-2026-00042"),
                        new OA\Property(property: "etat", type: "string", example: "RECUE"),
                        new OA\Property(property: "dateCreation", type: "string", format: "date-time", example: "2026-12-10T10:15:00+00:00"),
                    ]
                ),
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Données invalides")]
    #[OA\Response(response: 429, description: "Trop de demandes envoyées récemment")]
    #[OA\Tag(name: 'demande-devis')]
    public function create(
        Request $request,
        DemandeDevisRepository $demandeRepository,
        PanneauRepository $panneauRepository,
        ClientRepository $clientRepository,
        SendMailService $sendMailService,
        LoggerInterface $logger
    ): JsonResponse {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->unprocessable("Le corps de la requête JSON est invalide.");
        }

        // Limitation de débit par IP (5 demandes / 10 min)
        $ip = $request->getClientIp();
        if ($ip) {
            $since = new \DateTimeImmutable(sprintf('-%d minutes', self::RATE_LIMIT_WINDOW_MINUTES));
            if ($demandeRepository->countRecentByIp($ip, $since) >= self::RATE_LIMIT_MAX) {
                return new JsonResponse([
                    'code' => 429,
                    'message' => 'Trop de demandes envoyées récemment. Veuillez patienter quelques minutes avant de réessayer.',
                ], 429);
            }
        }

        // Validation consentement RGPD
        if (($payload['consentement'] ?? null) !== true) {
            return $this->unprocessable("Vous devez accepter le traitement de vos données personnelles.");
        }

        // Validation identité & coordonnées
        $prenom = trim((string) ($payload['prenom'] ?? ''));
        if ($prenom === '' || mb_strlen($prenom) > 100) {
            return $this->unprocessable("Le prénom est obligatoire (1 à 100 caractères).");
        }

        $nom = trim((string) ($payload['nom'] ?? ''));
        if ($nom === '' || mb_strlen($nom) > 100) {
            return $this->unprocessable("Le nom est obligatoire (1 à 100 caractères).");
        }

        $entreprise = isset($payload['entreprise']) && $payload['entreprise'] !== null
            ? trim((string) $payload['entreprise'])
            : null;
        if ($entreprise !== null && mb_strlen($entreprise) > 150) {
            return $this->unprocessable("Le nom de l'entreprise ne doit pas dépasser 150 caractères.");
        }

        $email = trim((string) ($payload['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            return $this->unprocessable("Veuillez saisir une adresse e-mail valide.");
        }

        $telephone = trim((string) ($payload['telephone'] ?? ''));
        if ($telephone === '' || mb_strlen($telephone) > 30) {
            return $this->unprocessable("Veuillez saisir un numéro de téléphone valide (30 caractères maximum).");
        }

        // Date de début souhaitée
        $dateDebutSouhaitee = null;
        $rawDate = $payload['dateDebutSouhaitee'] ?? null;
        if ($rawDate !== null && trim((string) $rawDate) !== '') {
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', trim((string) $rawDate));
            $errors = \DateTimeImmutable::getLastErrors();
            if ($parsedDate === false || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                return $this->unprocessable("La date de début souhaitée doit être au format AAAA-MM-JJ.");
            }
            $today = new \DateTimeImmutable('today');
            if ($parsedDate < $today) {
                return $this->unprocessable("La date de début souhaitée ne peut pas être antérieure à aujourd'hui.");
            }
            $dateDebutSouhaitee = $parsedDate;
        }

        // Durée souhaitée
        $dureeMois = null;
        $rawDuree = $payload['dureeMois'] ?? null;
        if ($rawDuree !== null && $rawDuree !== '') {
            if (!is_int($rawDuree) && !(is_string($rawDuree) && ctype_digit($rawDuree))) {
                return $this->unprocessable("La durée souhaitée est invalide.");
            }
            $dureeMois = (int) $rawDuree;
            if (!in_array($dureeMois, DemandeDevis::DUREES_AUTORISEES, true)) {
                return $this->unprocessable("La durée souhaitée doit être de 1, 2, 3, 6 ou 12 mois.");
            }
        }

        $dureeLibelle = isset($payload['dureeLibelle']) && $payload['dureeLibelle'] !== null
            ? mb_substr(trim((string) $payload['dureeLibelle']), 0, 100)
            : null;

        $message = isset($payload['message']) && $payload['message'] !== null
            ? trim((string) $payload['message'])
            : null;
        if ($message !== null && mb_strlen($message) > 2000) {
            return $this->unprocessable("Le message ne doit pas dépasser 2000 caractères.");
        }

        $source = isset($payload['source']) && $payload['source'] !== null
            ? mb_substr(trim((string) $payload['source']), 0, 50)
            : 'site';

        // Validation des panneaux sélectionnés
        $rawPanneaux = $payload['panneaux'] ?? [];
        if ($rawPanneaux === null) {
            $rawPanneaux = [];
        }
        if (!is_array($rawPanneaux)) {
            return $this->unprocessable("La liste des panneaux est invalide.");
        }
        if (count($rawPanneaux) > self::MAX_PANNEAUX) {
            return $this->unprocessable(sprintf("Une demande ne peut pas contenir plus de %d panneaux.", self::MAX_PANNEAUX));
        }

        /** @var array<int, array{panneau: Panneau, faces: list<Face|null>}> $resolvedItems */
        $resolvedItems = [];
        $emailSummaryPanneaux = [];

        foreach ($rawPanneaux as $item) {
            if (!is_array($item)) {
                return $this->unprocessable("Format d'élément panneau invalide.");
            }
            $code = trim((string) ($item['code'] ?? ''));
            if ($code === '') {
                return $this->unprocessable("Chaque panneau sélectionné doit comporter un code.");
            }

            $panneau = $panneauRepository->findOneBy(['code' => $code]);
            if ($panneau === null) {
                $panneau = $panneauRepository->createQueryBuilder('p')
                    ->andWhere('LOWER(p.code) = :code')
                    ->setParameter('code', mb_strtolower($code))
                    ->setMaxResults(1)
                    ->getQuery()
                    ->getOneOrNullResult();
            }

            if (!$panneau instanceof Panneau) {
                return $this->unprocessable(sprintf("Le panneau « %s » est introuvable.", $code));
            }

            $requestedFaceCodes = $item['faces'] ?? [];
            if ($requestedFaceCodes === null) {
                $requestedFaceCodes = [];
            }
            if (!is_array($requestedFaceCodes)) {
                return $this->unprocessable(sprintf("La liste des faces du panneau « %s » est invalide.", $panneau->getCode()));
            }

            $selectedFaces = [];
            $selectedFaceLabels = [];

            if (empty($requestedFaceCodes)) {
                // Vide = toutes les faces du panneau
                if ($panneau->getFaces()->isEmpty()) {
                    $selectedFaces[] = null;
                    $selectedFaceLabels[] = 'Toutes les faces';
                } else {
                    foreach ($panneau->getFaces() as $panneauFace) {
                        $selectedFaces[] = $panneauFace;
                        $selectedFaceLabels[] = (string) ($panneauFace->getCode() ?: ('Face ' . $panneauFace->getNumFace()));
                    }
                }
            } else {
                $seenFaceIds = [];
                foreach ($requestedFaceCodes as $rawFaceCode) {
                    $faceCode = trim((string) $rawFaceCode);
                    if ($faceCode === '') {
                        continue;
                    }
                    $matchedFace = null;
                    foreach ($panneau->getFaces() as $candidateFace) {
                        if (mb_strtolower((string) $candidateFace->getCode()) === mb_strtolower($faceCode)) {
                            $matchedFace = $candidateFace;
                            break;
                        }
                    }
                    if (!$matchedFace instanceof Face) {
                        return $this->unprocessable(sprintf(
                            "La face « %s » n'appartient pas au panneau « %s ».",
                            $faceCode,
                            $panneau->getCode()
                        ));
                    }
                    if (!isset($seenFaceIds[$matchedFace->getId()])) {
                        $seenFaceIds[$matchedFace->getId()] = true;
                        $selectedFaces[] = $matchedFace;
                        $selectedFaceLabels[] = (string) $matchedFace->getCode();
                    }
                }

                if (empty($selectedFaces)) {
                    if ($panneau->getFaces()->isEmpty()) {
                        $selectedFaces[] = null;
                        $selectedFaceLabels[] = 'Toutes les faces';
                    } else {
                        foreach ($panneau->getFaces() as $panneauFace) {
                            $selectedFaces[] = $panneauFace;
                            $selectedFaceLabels[] = (string) $panneauFace->getCode();
                        }
                    }
                }
            }

            $resolvedItems[] = [
                'panneau' => $panneau,
                'faces' => $selectedFaces,
            ];

            $villeParts = array_filter([
                $panneau->getLocalite()?->getLibelle(),
                $panneau->getCommune() ?: $panneau->getZone()?->getLibelle(),
            ]);
            $tarif = $panneau->getTarifMensuel();

            $emailSummaryPanneaux[] = [
                'code' => $panneau->getCode(),
                'ville' => !empty($villeParts) ? implode(' — ', $villeParts) : 'Non précisée',
                'format' => $panneau->getTaille()?->getDimension() ?? 'Non précisé',
                'faces' => implode(', ', $selectedFaceLabels),
                'tarif' => $tarif !== null ? number_format($tarif, 0, ',', ' ') . ' FCFA / mois' : 'À confirmer',
            ];
        }

        // Déduction du client uniquement depuis le JWT s'il y en a un (jamais depuis le payload)
        $authenticatedClient = $this->resolveAuthenticatedClient($clientRepository);

        $now = new \DateTimeImmutable();
        $demande = new DemandeDevis();
        $demande->setNumero('TMP-' . bin2hex(random_bytes(8)));
        $demande->setPrenom($prenom);
        $demande->setNom($nom);
        $demande->setEntreprise($entreprise);
        $demande->setEmail($email);
        $demande->setTelephone($telephone);
        $demande->setDateDebutSouhaitee($dateDebutSouhaitee);
        $demande->setDureeMois($dureeMois);
        $demande->setDureeLibelle($dureeLibelle);
        $demande->setMessage($message);
        $demande->setConsentementAt($now);
        $demande->setClient($authenticatedClient);
        $demande->setEtat(DemandeDevis::ETAT_RECUE);
        $demande->setSource($source);
        $demande->setIp($ip);
        $demande->setCreatedAt($now);
        $demande->setUpdatedAt($now);

        foreach ($resolvedItems as $resolved) {
            foreach ($resolved['faces'] as $face) {
                $ligne = new DemandeDevisLigne();
                $ligne->setPanneau($resolved['panneau']);
                $ligne->setFace($face);
                $demande->addLigne($ligne);
            }
        }

        $historique = new DemandeDevisHistorique();
        $historique->setAncienEtat(null);
        $historique->setNouvelEtat(DemandeDevis::ETAT_RECUE);
        $historique->setCommentaire('Demande créée depuis le site public.');
        $historique->setAuteur($this->getAuthenticatedUser());
        $historique->setCreatedAt($now);
        $demande->addHistorique($historique);

        $this->em->wrapInTransaction(function () use ($demande, $now): void {
            $this->em->persist($demande);
            $this->em->flush();

            $demande->setNumero(sprintf('GO-%s-%05d', $now->format('Y'), $demande->getId()));
            $this->em->flush();
        });

        // Envoi des e-mails (sans bloquer la réponse 201 en cas d'indisponibilité SMTP)
        $fromAddress = $_ENV['MAILER_FROM'] ?? $_SERVER['MAILER_FROM'] ?? 'no-reply@globaloutdoor.ci';
        $backofficeBase = rtrim($_ENV['BACKOFFICE_URL'] ?? $_SERVER['BACKOFFICE_URL'] ?? 'https://admin.globaloutdoor.ci', '/');
        $backofficeUrl = $backofficeBase . '/demandes-devis/' . $demande->getId();

        try {
            $sendMailService->send(
                $fromAddress,
                'sales@globaloutdoor.ci',
                sprintf('[GLOBAL OUTDOOR] Nouvelle demande de devis %s — %s %s', $demande->getNumero(), $demande->getPrenom(), $demande->getNom()),
                'demande_devis_interne',
                [
                    'demande' => $demande,
                    'panneaux' => $emailSummaryPanneaux,
                    'backofficeUrl' => $backofficeUrl,
                ]
            );
        } catch (\Throwable $e) {
            $logger->error('Échec envoi notification interne demande de devis : ' . $e->getMessage());
        }

        try {
            $sendMailService->send(
                $fromAddress,
                $demande->getEmail(),
                sprintf('GLOBAL OUTDOOR — Votre demande de devis %s', $demande->getNumero()),
                'demande_devis_accuse',
                [
                    'demande' => $demande,
                    'panneaux' => $emailSummaryPanneaux,
                ]
            );
        } catch (\Throwable $e) {
            $logger->error('Échec envoi accusé de réception demande de devis : ' . $e->getMessage());
        }

        return new JsonResponse([
            'data' => [
                'id' => $demande->getId(),
                'numero' => $demande->getNumero(),
                'etat' => $demande->getEtat(),
                'dateCreation' => $demande->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ],
        ], 201);
    }

    #[Route('/mine', methods: ['GET'])]
    #[OA\Get(
        summary: "Mes demandes de devis (espace client)",
        description: "Retourne les demandes rattachées au client connecté ainsi que celles effectuées sans compte avec son adresse e-mail, triées par date décroissante."
    )]
    #[OA\Response(
        response: 200,
        description: "Liste des demandes du client",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "data",
                    type: "array",
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: "id", type: "integer", example: 42),
                            new OA\Property(property: "numero", type: "string", example: "GO-2026-00042"),
                            new OA\Property(property: "dateCreation", type: "string", format: "date-time", example: "2026-12-10T10:15:00+00:00"),
                            new OA\Property(
                                property: "panneaux",
                                type: "array",
                                items: new OA\Items(
                                    properties: [
                                        new OA\Property(property: "code", type: "string", example: "IVC A 003"),
                                    ]
                                )
                            ),
                            new OA\Property(property: "etat", type: "string", example: "DEVIS_ENVOYE"),
                            new OA\Property(property: "etatLibelle", type: "string", example: "Devis envoyé"),
                        ]
                    )
                ),
            ]
        )
    )]
    #[OA\Response(response: 401, description: "Non authentifié")]
    #[OA\Response(response: 403, description: "Accès réservé aux clients")]
    #[OA\Tag(name: 'demande-devis')]
    public function mine(
        DemandeDevisRepository $demandeRepository,
        ClientRepository $clientRepository
    ): JsonResponse {
        $user = $this->getAuthenticatedUser();
        if ($user === null) {
            return new JsonResponse(['code' => 401, 'message' => 'Authentification requise.'], 401);
        }

        if (!$this->isClientUser($user)) {
            return new JsonResponse(['code' => 403, 'message' => 'Cet espace est réservé aux comptes clients.'], 403);
        }

        $client = $this->resolveAuthenticatedClient($clientRepository);
        $emails = array_filter([
            $user->getEmail(),
            $client?->getEmail(),
        ]);

        $demandes = $demandeRepository->findForClient($client, $emails);

        $data = array_map(function (DemandeDevis $demande): array {
            $uniqueCodes = [];
            $panneaux = [];
            foreach ($demande->getLignes() as $ligne) {
                $code = $ligne->getPanneau()?->getCode();
                if ($code !== null && !isset($uniqueCodes[$code])) {
                    $uniqueCodes[$code] = true;
                    $panneaux[] = ['code' => $code];
                }
            }

            return [
                'id' => $demande->getId(),
                'numero' => $demande->getNumero(),
                'dateCreation' => $demande->getCreatedAt()?->format(\DateTimeInterface::ATOM),
                'panneaux' => $panneaux,
                'etat' => $demande->getEtat(),
                'etatLibelle' => $demande->getEtatLibelle(),
            ];
        }, $demandes);

        return new JsonResponse(['data' => $data], 200);
    }

    #[Route('', methods: ['GET'])]
    #[Route('/', methods: ['GET'])]
    #[OA\Get(
        summary: "Lister les demandes de devis (back-office admin)",
        description: "Liste toutes les demandes de devis pour l'équipe commerciale avec filtres facultatifs : etat, q (nom, prénom, entreprise, e-mail, numéro), du (YYYY-MM-DD), au (YYYY-MM-DD)."
    )]
    #[OA\Parameter(name: 'etat', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['RECUE', 'EN_COURS', 'DEVIS_ENVOYE', 'ACCEPTEE', 'REFUSEE', 'ANNULEE']))]
    #[OA\Parameter(name: 'q', in: 'query', required: false, schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'du', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter(name: 'au', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Response(response: 200, description: "Liste des demandes de devis")]
    #[OA\Response(response: 401, description: "Non authentifié")]
    #[OA\Response(response: 403, description: "Accès réservé aux administrateurs")]
    #[OA\Tag(name: 'demande-devis')]
    public function index(Request $request, DemandeDevisRepository $demandeRepository): JsonResponse
    {
        $adminCheck = $this->requireAdmin();
        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $etat = $request->query->get('etat');
        if ($etat !== null && $etat !== '' && !isset(DemandeDevis::ETATS[strtoupper(trim((string) $etat))])) {
            return $this->unprocessable("Filtre d'état invalide.");
        }

        $q = $request->query->get('q');

        $du = null;
        if ($request->query->get('du')) {
            $du = \DateTimeImmutable::createFromFormat('!Y-m-d', trim((string) $request->query->get('du'))) ?: null;
            if ($du === null) {
                return $this->unprocessable("Le filtre 'du' doit être au format AAAA-MM-JJ.");
            }
        }

        $au = null;
        if ($request->query->get('au')) {
            $au = \DateTimeImmutable::createFromFormat('!Y-m-d', trim((string) $request->query->get('au'))) ?: null;
            if ($au === null) {
                return $this->unprocessable("Le filtre 'au' doit être au format AAAA-MM-JJ.");
            }
        }

        $demandes = $demandeRepository->findFilteredForAdmin(
            $etat ? strtoupper(trim((string) $etat)) : null,
            $q ? (string) $q : null,
            $du,
            $au
        );

        $data = array_map(fn (DemandeDevis $d) => $this->formatDemandeSummary($d), $demandes);

        return new JsonResponse([
            'code' => 200,
            'message' => $this->getMessage(),
            'data' => $data,
        ], 200);
    }

    #[Route('/get/one/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[OA\Get(
        summary: "Détail d'une demande de devis (back-office admin)",
        description: "Retourne le détail complet d'une demande de devis avec ses lignes (panneaux + faces) et l'historique des changements d'état."
    )]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: "Détail de la demande")]
    #[OA\Response(response: 404, description: "Demande introuvable")]
    #[OA\Tag(name: 'demande-devis')]
    public function getOne(int $id, DemandeDevisRepository $demandeRepository): JsonResponse
    {
        $adminCheck = $this->requireAdmin();
        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $demande = $demandeRepository->find($id);
        if (!$demande instanceof DemandeDevis) {
            return $this->respondNotFound('Demande de devis introuvable.');
        }

        return new JsonResponse([
            'code' => 200,
            'message' => $this->getMessage(),
            'data' => $this->formatDemandeDetail($demande),
        ], 200);
    }

    #[Route('/update/{id}', methods: ['POST', 'PUT'], requirements: ['id' => '\d+'])]
    #[OA\Post(
        summary: "Mettre à jour l'état d'une demande de devis (back-office admin)",
        description: "Change l'état de la demande et historise le changement (auteur, date, commentaire).",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['etat'],
                properties: [
                    new OA\Property(property: "etat", type: "string", enum: ['RECUE', 'EN_COURS', 'DEVIS_ENVOYE', 'ACCEPTEE', 'REFUSEE', 'ANNULEE'], example: "DEVIS_ENVOYE"),
                    new OA\Property(property: "commentaire", type: "string", nullable: true, example: "Proforma envoyée par e-mail au client."),
                ]
            )
        )
    )]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: "État mis à jour")]
    #[OA\Response(response: 404, description: "Demande introuvable")]
    #[OA\Response(response: 422, description: "État invalide")]
    #[OA\Tag(name: 'demande-devis')]
    public function update(int $id, Request $request, DemandeDevisRepository $demandeRepository): JsonResponse
    {
        $adminCheck = $this->requireAdmin();
        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $demande = $demandeRepository->find($id);
        if (!$demande instanceof DemandeDevis) {
            return $this->respondNotFound('Demande de devis introuvable.');
        }

        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            $payload = $request->request->all();
        }

        $nouvelEtat = strtoupper(trim((string) ($payload['etat'] ?? '')));
        if ($nouvelEtat === '' || !isset(DemandeDevis::ETATS[$nouvelEtat])) {
            return $this->unprocessable(sprintf(
                "État invalide. Valeurs acceptées : %s.",
                implode(', ', array_keys(DemandeDevis::ETATS))
            ));
        }

        $commentaire = isset($payload['commentaire']) && $payload['commentaire'] !== null
            ? trim((string) $payload['commentaire'])
            : null;

        $adminUser = $this->getAuthenticatedUser();
        $ancienEtat = $demande->getEtat();

        $historique = new DemandeDevisHistorique();
        $historique->setAncienEtat($ancienEtat);
        $historique->setNouvelEtat($nouvelEtat);
        $historique->setCommentaire($commentaire);
        $historique->setAuteur($adminUser);
        $historique->setCreatedAt(new \DateTimeImmutable());

        $demande->setEtat($nouvelEtat);
        $demande->setTraitePar($adminUser);
        $demande->setUpdatedAt(new \DateTimeImmutable());
        $demande->addHistorique($historique);

        $this->em->flush();

        return new JsonResponse([
            'code' => 200,
            'message' => 'État de la demande mis à jour avec succès.',
            'data' => $this->formatDemandeDetail($demande),
        ], 200);
    }

    #[Route('/convertir/{id}', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[OA\Post(
        summary: "Convertir une demande de devis en commande (back-office admin)",
        description: "Crée une commande à partir des lignes de la demande de devis. Si la demande n'est pas encore rattachée à un client, associe le client existant par e-mail ou en crée un.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['dateDebut', 'dateFin', 'impressionVisuelle'],
                properties: [
                    new OA\Property(property: "dateDebut", type: "string", format: "date", example: "2027-01-15"),
                    new OA\Property(property: "dateFin", type: "string", format: "date", example: "2027-04-15"),
                    new OA\Property(property: "impressionVisuelle", type: "string", enum: ['avec', 'sans'], example: "avec"),
                ]
            )
        )
    )]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 201, description: "Commande créée à partir de la demande")]
    #[OA\Response(response: 404, description: "Demande introuvable")]
    #[OA\Response(response: 422, description: "Données invalides ou demande déjà convertie")]
    #[OA\Tag(name: 'demande-devis')]
    public function convertir(
        int $id,
        Request $request,
        DemandeDevisRepository $demandeRepository,
        ClientRepository $clientRepository,
        TypeClientRepository $typeClientRepository,
        CommandeRepository $commandeRepository,
        LigneRepository $ligneRepository,
        FaceRepository $faceRepository,
        AvecImpressionRepository $avecImpressionRepository,
        SansImpressionRepository $sansImpressionRepository
    ): JsonResponse {
        $adminCheck = $this->requireAdmin();
        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $demande = $demandeRepository->find($id);
        if (!$demande instanceof DemandeDevis) {
            return $this->respondNotFound('Demande de devis introuvable.');
        }

        if ($demande->getCommande() !== null) {
            return $this->unprocessable(sprintf(
                "Cette demande a déjà été convertie en commande (%s).",
                $demande->getCommande()->getLibelle()
            ));
        }

        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            $payload = $request->request->all();
        }

        $rawDebut = trim((string) ($payload['dateDebut'] ?? ''));
        $rawFin = trim((string) ($payload['dateFin'] ?? ''));
        $impressionVisuelle = strtolower(trim((string) ($payload['impressionVisuelle'] ?? '')));

        $dateDebut = \DateTime::createFromFormat('!Y-m-d', $rawDebut);
        $dateFin = \DateTime::createFromFormat('!Y-m-d', $rawFin);
        if (!$dateDebut || !$dateFin) {
            return $this->unprocessable("Les dates dateDebut et dateFin doivent être au format AAAA-MM-JJ.");
        }
        if ($dateFin <= $dateDebut) {
            return $this->unprocessable("La date de fin doit être postérieure à la date de début.");
        }
        if (!in_array($impressionVisuelle, ['avec', 'sans'], true)) {
            return $this->unprocessable("Le champ impressionVisuelle doit valoir 'avec' ou 'sans'.");
        }

        // Collecter les faces à réserver depuis les lignes de la demande
        /** @var Face[] $facesToBook */
        $facesToBook = [];
        $seenFaceIds = [];

        foreach ($demande->getLignes() as $demandeLigne) {
            $face = $demandeLigne->getFace();
            if ($face instanceof Face) {
                if (!isset($seenFaceIds[$face->getId()])) {
                    $seenFaceIds[$face->getId()] = true;
                    $facesToBook[] = $face;
                }
            } elseif ($demandeLigne->getPanneau() !== null) {
                foreach ($demandeLigne->getPanneau()->getFaces() as $panneauFace) {
                    if (!isset($seenFaceIds[$panneauFace->getId()])) {
                        $seenFaceIds[$panneauFace->getId()] = true;
                        $facesToBook[] = $panneauFace;
                    }
                }
            }
        }

        if (empty($facesToBook)) {
            return $this->unprocessable("Cette demande ne contient aucune face de panneau à convertir en commande.");
        }

        $adminUser = $this->getAuthenticatedUser();

        $commande = $this->em->wrapInTransaction(function () use (
            $demande,
            $facesToBook,
            $dateDebut,
            $dateFin,
            $impressionVisuelle,
            $adminUser,
            $clientRepository,
            $typeClientRepository,
            $commandeRepository,
            $ligneRepository,
            $faceRepository,
            $avecImpressionRepository,
            $sansImpressionRepository
        ): Commande {
            $client = $demande->getClient();
            if ($client === null) {
                $existingUser = $this->userRepository->findOneByEmailInsensitive($demande->getEmail());
                if ($existingUser !== null && $existingUser->getPersonne() instanceof Client) {
                    $client = $existingUser->getPersonne();
                } else {
                    $client = $clientRepository->findOneByEmailInsensitive($demande->getEmail());
                }

                if ($client === null) {
                    $typeIndividual = $typeClientRepository->findOneBy(['code' => 'individual']);
                    if ($typeIndividual === null) {
                        $typeIndividual = new TypeClient();
                        $typeIndividual->setCode('individual');
                        $typeIndividual->setLibelle('Particulier');
                        $this->em->persist($typeIndividual);
                    }

                    $client = new Client();
                    $client->setTypeClient($typeIndividual);
                    $client->setNom($demande->getNom());
                    $client->setPrenoms($demande->getPrenom());
                    $client->setEmail($demande->getEmail());
                    $client->setContact($demande->getTelephone());
                    $client->setEntreprise($demande->getEntreprise());
                    $client->setConsentementAt($demande->getConsentementAt());
                    $client->setCreatedBy($adminUser);
                    $client->setUpdatedBy($adminUser);
                    $this->em->persist($client);
                }

                $demande->setClient($client);
            }

            $commande = new Commande();
            $commande->setCode($this->generateCommandeCode());
            $commande->setLibelle($this->generateCommandeLibelleParJour());
            $commande->setImpressionVisuelle($impressionVisuelle);
            $commande->setClient($client);
            $commande->setDateDebut($dateDebut);
            $commande->setDateFin($dateFin);
            $commande->setNombreJour((string) $dateDebut->diff($dateFin)->days);
            $commande->setCreatedBy($adminUser);
            $commande->setUpdatedBy($adminUser);
            $commandeRepository->add($commande, false);

            $somme = 0.0;
            foreach ($facesToBook as $face) {
                $prix = is_numeric($face->getPrix()) ? (float) $face->getPrix() : 0.0;
                $somme += $prix;

                $ligne = new Ligne();
                $ligne->setFace($face);
                $ligne->setPrix((string) $face->getPrix());
                $ligne->setDateDebut($dateDebut);
                $ligne->setDateFin($dateFin);
                $ligne->setCommande($commande);
                $ligneRepository->add($ligne);

                $face->setEtat(Face::ETAT['Reserve']);
                $face->setDateDebut($dateDebut);
                $face->setDateFin($dateFin);
                $faceRepository->add($face);
            }

            $commande->setMontantProvisoire((string) $somme);

            if ($impressionVisuelle === 'avec') {
                $avecImpression = new AvecImpression();
                $avecImpression->setEtape('etape_1');
                $avecImpression->setCreatedBy($adminUser);
                $avecImpression->setUpdatedBy($adminUser);
                $avecImpressionRepository->add($avecImpression, false);
                $commande->setAvecImpression($avecImpression);
            } else {
                $sansImpression = new SansImpression();
                $sansImpression->setEtape('etape_1');
                $sansImpression->setCreatedBy($adminUser);
                $sansImpression->setUpdatedBy($adminUser);
                $sansImpressionRepository->add($sansImpression, false);
                $commande->setSansImpression($sansImpression);
            }

            $ancienEtat = $demande->getEtat();
            $demande->setCommande($commande);
            $demande->setEtat(DemandeDevis::ETAT_ACCEPTEE);
            $demande->setTraitePar($adminUser);
            $demande->setUpdatedAt(new \DateTimeImmutable());

            $historique = new DemandeDevisHistorique();
            $historique->setAncienEtat($ancienEtat);
            $historique->setNouvelEtat(DemandeDevis::ETAT_ACCEPTEE);
            $historique->setCommentaire(sprintf('Demande convertie en commande %s.', $commande->getLibelle()));
            $historique->setAuteur($adminUser);
            $historique->setCreatedAt(new \DateTimeImmutable());
            $demande->addHistorique($historique);

            $this->em->flush();

            return $commande;
        });

        return new JsonResponse([
            'code' => 201,
            'message' => 'Demande convertie en commande avec succès.',
            'data' => [
                'demandeId' => $demande->getId(),
                'numero' => $demande->getNumero(),
                'etat' => $demande->getEtat(),
                'commandeId' => $commande->getId(),
                'commandeCode' => $commande->getCode(),
                'commandeLibelle' => $commande->getLibelle(),
                'clientId' => $commande->getClient()?->getId(),
            ],
        ], 201);
    }

    private function formatDemandeSummary(DemandeDevis $demande): array
    {
        $uniqueCodes = [];
        $panneaux = [];
        foreach ($demande->getLignes() as $ligne) {
            $code = $ligne->getPanneau()?->getCode();
            if ($code !== null && !isset($uniqueCodes[$code])) {
                $uniqueCodes[$code] = true;
                $panneaux[] = ['code' => $code];
            }
        }

        return [
            'id' => $demande->getId(),
            'numero' => $demande->getNumero(),
            'prenom' => $demande->getPrenom(),
            'nom' => $demande->getNom(),
            'entreprise' => $demande->getEntreprise(),
            'email' => $demande->getEmail(),
            'telephone' => $demande->getTelephone(),
            'dateDebutSouhaitee' => $demande->getDateDebutSouhaitee()?->format('Y-m-d'),
            'dureeMois' => $demande->getDureeMois(),
            'dureeLibelle' => $demande->getDureeLibelle(),
            'etat' => $demande->getEtat(),
            'etatLibelle' => $demande->getEtatLibelle(),
            'source' => $demande->getSource(),
            'panneaux' => $panneaux,
            'nbLignes' => $demande->getLignes()->count(),
            'clientId' => $demande->getClient()?->getId(),
            'commandeId' => $demande->getCommande()?->getId(),
            'dateCreation' => $demande->getCreatedAt()?->format(\DateTimeInterface::ATOM),
            'dateMaj' => $demande->getUpdatedAt()?->format(\DateTimeInterface::ATOM),
        ];
    }

    private function formatDemandeDetail(DemandeDevis $demande): array
    {
        $lignes = [];
        $groupedPanneaux = [];

        foreach ($demande->getLignes() as $ligne) {
            $panneau = $ligne->getPanneau();
            $face = $ligne->getFace();

            $lignes[] = [
                'id' => $ligne->getId(),
                'panneau' => $panneau ? [
                    'id' => $panneau->getId(),
                    'code' => $panneau->getCode(),
                    'slug' => $panneau->getSlug(),
                    'localite' => $panneau->getLocalite() ? [
                        'id' => $panneau->getLocalite()->getId(),
                        'libelle' => $panneau->getLocalite()->getLibelle(),
                    ] : null,
                    'commune' => $panneau->getCommune(),
                    'taille' => $panneau->getTaille()?->getDimension(),
                    'tarifMensuel' => $panneau->getTarifMensuel(),
                    'localisation' => $panneau->getLocalisation(),
                ] : null,
                'face' => $face ? [
                    'id' => $face->getId(),
                    'code' => $face->getCode(),
                    'numFace' => $face->getNumFace(),
                    'prix' => $face->getPrix(),
                    'etat' => $face->getEtat(),
                    'legende' => $face->getLegende(),
                ] : null,
            ];

            if ($panneau !== null) {
                $pid = $panneau->getId();
                if (!isset($groupedPanneaux[$pid])) {
                    $groupedPanneaux[$pid] = [
                        'id' => $panneau->getId(),
                        'code' => $panneau->getCode(),
                        'slug' => $panneau->getSlug(),
                        'localite' => $panneau->getLocalite()?->getLibelle(),
                        'commune' => $panneau->getCommune(),
                        'taille' => $panneau->getTaille()?->getDimension(),
                        'tarifMensuel' => $panneau->getTarifMensuel(),
                        'faces' => [],
                    ];
                }
                if ($face !== null) {
                    $groupedPanneaux[$pid]['faces'][] = [
                        'id' => $face->getId(),
                        'code' => $face->getCode(),
                        'numFace' => $face->getNumFace(),
                        'prix' => $face->getPrix(),
                        'etat' => $face->getEtat(),
                        'legende' => $face->getLegende(),
                    ];
                }
            }
        }

        $historiques = [];
        foreach ($demande->getHistoriques() as $hist) {
            $historiques[] = [
                'id' => $hist->getId(),
                'ancienEtat' => $hist->getAncienEtat(),
                'ancienEtatLibelle' => $hist->getAncienEtat() ? (DemandeDevis::ETATS[$hist->getAncienEtat()] ?? $hist->getAncienEtat()) : null,
                'nouvelEtat' => $hist->getNouvelEtat(),
                'nouvelEtatLibelle' => DemandeDevis::ETATS[$hist->getNouvelEtat()] ?? $hist->getNouvelEtat(),
                'commentaire' => $hist->getCommentaire(),
                'auteur' => $hist->getAuteur() ? [
                    'id' => $hist->getAuteur()->getId(),
                    'email' => $hist->getAuteur()->getEmail(),
                ] : null,
                'dateCreation' => $hist->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ];
        }

        $client = $demande->getClient();
        $commande = $demande->getCommande();

        return [
            'id' => $demande->getId(),
            'numero' => $demande->getNumero(),
            'prenom' => $demande->getPrenom(),
            'nom' => $demande->getNom(),
            'entreprise' => $demande->getEntreprise(),
            'email' => $demande->getEmail(),
            'telephone' => $demande->getTelephone(),
            'dateDebutSouhaitee' => $demande->getDateDebutSouhaitee()?->format('Y-m-d'),
            'dureeMois' => $demande->getDureeMois(),
            'dureeLibelle' => $demande->getDureeLibelle(),
            'message' => $demande->getMessage(),
            'consentementAt' => $demande->getConsentementAt()?->format(\DateTimeInterface::ATOM),
            'etat' => $demande->getEtat(),
            'etatLibelle' => $demande->getEtatLibelle(),
            'source' => $demande->getSource(),
            'client' => $client ? [
                'id' => $client->getId(),
                'nom' => $client->getNom(),
                'prenoms' => $client->getPrenoms(),
                'email' => $client->getEmail(),
                'contact' => $client->getContact(),
                'entreprise' => $client->getEntreprise(),
            ] : null,
            'traitePar' => $demande->getTraitePar() ? [
                'id' => $demande->getTraitePar()->getId(),
                'email' => $demande->getTraitePar()->getEmail(),
            ] : null,
            'commandeId' => $commande?->getId(),
            'commande' => $commande ? [
                'id' => $commande->getId(),
                'code' => $commande->getCode(),
                'libelle' => $commande->getLibelle(),
                'etat' => $commande->getEtat(),
            ] : null,
            'panneaux' => array_values($groupedPanneaux),
            'lignes' => $lignes,
            'historiques' => $historiques,
            'dateCreation' => $demande->getCreatedAt()?->format(\DateTimeInterface::ATOM),
            'dateMaj' => $demande->getUpdatedAt()?->format(\DateTimeInterface::ATOM),
        ];
    }

    private function unprocessable(string $message): JsonResponse
    {
        return new JsonResponse([
            'code' => 422,
            'message' => $message,
        ], 422);
    }

    private function getAuthenticatedUser(): ?User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }

    private function resolveAuthenticatedClient(ClientRepository $clientRepository): ?Client
    {
        $user = $this->getAuthenticatedUser();
        if ($user === null) {
            return null;
        }

        if ($user->getPersonne() instanceof Client) {
            return $user->getPersonne();
        }

        if ($user->getTypeUser() === 'CLIENT' && $user->getEmail()) {
            return $clientRepository->findOneByEmailInsensitive($user->getEmail());
        }

        return null;
    }

    private function isClientUser(User $user): bool
    {
        return $user->getTypeUser() === 'CLIENT' || $user->getPersonne() instanceof Client;
    }

    private function isAdminUser(User $user): bool
    {
        return $user->getTypeUser() === 'ADMIN'
            || in_array('ROLE_ADMIN', $user->getRoles(), true)
            || $user->getPersonne() instanceof Admin;
    }

    private function requireAdmin(): ?JsonResponse
    {
        $user = $this->getAuthenticatedUser();
        if ($user === null) {
            return new JsonResponse([
                'code' => 401,
                'message' => 'Authentification requise.',
            ], 401);
        }

        if (!$this->isAdminUser($user)) {
            return new JsonResponse([
                'code' => 403,
                'message' => 'Accès réservé aux administrateurs.',
            ], 403);
        }

        return null;
    }

    private function generateCommandeCode(): string
    {
        $nb = (int) $this->em->createQueryBuilder()
            ->select('COUNT(c.id)')
            ->from(Commande::class, 'c')
            ->getQuery()
            ->getSingleScalarResult();

        return str_pad('COMD-' . ($nb + 1), 3, '0', STR_PAD_LEFT);
    }

    private function generateCommandeLibelleParJour(): string
    {
        $date = (new \DateTime())->format('Ymd');
        $count = (int) $this->em->createQueryBuilder()
            ->select('COUNT(c.id)')
            ->from(Commande::class, 'c')
            ->where('c.dateCommande BETWEEN :start AND :end')
            ->setParameter('start', (new \DateTime())->setTime(0, 0, 0))
            ->setParameter('end', (new \DateTime())->setTime(23, 59, 59))
            ->getQuery()
            ->getSingleScalarResult();

        return sprintf('COMD-%s-%04d', $date, $count + 1);
    }
}
