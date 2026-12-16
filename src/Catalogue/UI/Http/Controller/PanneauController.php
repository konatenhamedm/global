<?php

namespace App\Catalogue\UI\Http\Controller;

use App\Shared\UI\Http\ApiController;
use App\DTO\PanneauDTO;
use App\Entity\Face;
use App\Entity\Ligne;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Entity\Panneau;
use App\Entity\SousType;
use App\Entity\Substrat;
use App\Repository\IlluminationRepository;
use App\Repository\LigneRepository;
use App\Repository\LocaliteRepository;
use App\Repository\OrientationRepository;
use App\Repository\PanneauRepository;
use App\Repository\SousTypeRepository;
use App\Repository\SpecificationRepository;
use App\Repository\SubstratRepository;
use App\Repository\SuperficieRepository;
use App\Repository\TailleRepository;
use App\Repository\TypeRepository;
use App\Repository\UserRepository;
use App\Repository\ZoneRepository;
use App\Service\Utils;
use DateTime;
use Doctrine\DBAL\Types\TypeRegistry;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use PhpParser\Node\Stmt\TryCatch;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

#[Route('/api/panneau')]
class PanneauController extends ApiController
{
    #[Route('', methods: ['GET'])]
    #[Route('/', methods: ['GET'])]
    #[OA\Get(
        summary: "Lister tous les panneaux",
        description: "Retourne la liste complète des panneaux publicitaires enregistrés dans le système (endpoint public)."
    )]
    #[OA\Parameter(
        name: 'actif',
        in: 'query',
        required: false,
        description: "Filtre optionnel : 1/true (actifs uniquement) ou 0/false (inactifs uniquement).",
        schema: new OA\Schema(type: 'string', enum: ['1', '0', 'true', 'false'])
    )]
    #[OA\Response(
        response: 200,
        description: "Liste des panneaux récupérée avec succès",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 200),
                new OA\Property(property: "message", type: "string", example: "Operation effectuée avec succes"),
                new OA\Property(
                    property: "data",
                    type: "array",
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: "id", type: "integer", example: 1),
                            new OA\Property(property: "code", type: "string", example: "IVC A 003"),
                            new OA\Property(property: "slug", type: "string", example: "ivc-a-003"),
                            new OA\Property(property: "gpsLat", type: "string", example: "5.3600"),
                            new OA\Property(property: "gpsLong", type: "string", example: "-4.0083"),
                            new OA\Property(property: "gpsConfirme", type: "boolean", example: true),
                            new OA\Property(property: "commune", type: "string", nullable: true, example: "Plateau"),
                            new OA\Property(property: "gamme", type: "string", nullable: true, example: "SuperSign"),
                            new OA\Property(property: "trafic", type: "integer", nullable: true, example: 85000),
                            new OA\Property(property: "disponible", type: "boolean", example: true),
                            new OA\Property(property: "vedette", type: "boolean", example: false),
                            new OA\Property(property: "actif", type: "boolean", example: true),
                            new OA\Property(property: "tarifMensuel", type: "number", nullable: true, example: 1960000),
                            new OA\Property(property: "surface", type: "number", nullable: true, example: 60),
                            new OA\Property(property: "vignette", type: "object", nullable: true),
                            new OA\Property(property: "zone", type: "string", example: "Zone Nord"),
                            new OA\Property(property: "localisation", type: "string", example: "Abidjan, Cocody"),
                            new OA\Property(property: "type", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "sousType", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "taille", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "dimension", type: "string")]),
                            new OA\Property(property: "localite", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "faces", type: "array", items: new OA\Items(type: "object")),
                        ]
                    )
                ),
                new OA\Property(property: "errors", type: "array", items: new OA\Items(type: "string"), example: []),
            ]
        )
    )]
    #[OA\Response(
        response: 500,
        description: "Erreur interne du serveur",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 500),
                new OA\Property(property: "message", type: "string", example: "Erreur interne du serveur"),
                new OA\Property(property: "data", nullable: true, example: null),
            ]
        )
    )]
    #[OA\Tag(name: 'panneau')]
    public function index(Request $request, PanneauRepository $panneauRepository): Response
    {
        try {
            $actifFilter = null;
            if ($request->query->has('actif')) {
                $raw = strtolower(trim((string) $request->query->get('actif')));
                if (in_array($raw, ['1', 'true'], true)) {
                    $actifFilter = true;
                } elseif (in_array($raw, ['0', 'false'], true)) {
                    $actifFilter = false;
                }
            }

            $panneaus = $panneauRepository->findAllWithRelations($actifFilter);
            $response = $this->responseData($panneaus, 'group1', ['Content-Type' => 'application/json']);
        } catch (\Exception $exception) {
            $this->setMessage($exception->getMessage());
            $response = $this->response('[]');
        }

        return $response;
    }

    #[Route('/panneau/utilises', methods: ['GET'])]
    #[OA\Get(
        summary: "Lister les panneaux avec l'état de leurs faces et réservations en cours",
        description: "Retourne la liste des panneaux avec pour chaque face : son état, son prix, ses images et les périodes de réservation actives. Utile pour afficher la disponibilité sur le calendrier."
    )]
    #[OA\Response(
        response: 200,
        description: "Liste des panneaux avec état des faces",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 200),
                new OA\Property(property: "message", type: "string", example: "Operation effectuée avec succes"),
                new OA\Property(
                    property: "data",
                    type: "array",
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: "id", type: "integer", example: 1),
                            new OA\Property(property: "code", type: "string", example: "PAN-001"),
                            new OA\Property(property: "gpsLong", type: "string", example: "-4.0083"),
                            new OA\Property(property: "gpsLat", type: "string", example: "5.3600"),
                            new OA\Property(property: "type", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "sousType", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "taille", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string", description: "Dimension ex: 4x3m")]),
                            new OA\Property(property: "localite", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "superficie", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "orientation", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "substrat", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "specification", type: "object", properties: [new OA\Property(property: "id", type: "integer"), new OA\Property(property: "libelle", type: "string")]),
                            new OA\Property(property: "zone", type: "string", example: "Zone Nord"),
                            new OA\Property(property: "localisation", type: "string", example: "Abidjan, Cocody"),
                            new OA\Property(
                                property: "faces",
                                type: "array",
                                items: new OA\Items(
                                    properties: [
                                        new OA\Property(property: "id", type: "integer", example: 5),
                                        new OA\Property(property: "numFace", type: "integer", example: 1),
                                        new OA\Property(property: "etat", type: "string", enum: ["Libre", "Reserve", "Encours"], example: "Libre"),
                                        new OA\Property(property: "code", type: "string", example: "FACE-001"),
                                        new OA\Property(property: "prix", type: "number", format: "float", example: 1500000),
                                        new OA\Property(
                                            property: "imagePrincipale",
                                            type: "object",
                                            properties: [
                                                new OA\Property(property: "alt", type: "string", example: "Panneau face 1"),
                                                new OA\Property(property: "path", type: "string", example: "media_deeps/image.jpg"),
                                            ]
                                        ),
                                        new OA\Property(
                                            property: "allReservationsEnCours",
                                            type: "array",
                                            description: "Périodes de réservation actives sur cette face",
                                            items: new OA\Items(
                                                properties: [
                                                    new OA\Property(property: "dateDebut", type: "string", format: "date", example: "2025-01-15"),
                                                    new OA\Property(property: "dateFin", type: "string", format: "date", example: "2025-03-15"),
                                                ]
                                            )
                                        ),
                                    ]
                                )
                            ),
                        ]
                    )
                ),
                new OA\Property(property: "errors", type: "array", items: new OA\Items(type: "string"), example: []),
            ]
        )
    )]
    #[OA\Response(
        response: 500,
        description: "Erreur interne du serveur",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 500),
                new OA\Property(property: "message", type: "string", example: "Erreur interne du serveur"),
                new OA\Property(property: "data", nullable: true, example: null),
            ]
        )
    )]
    #[OA\Tag(name: 'panneau')]
    public function listePanneauxLibre(
        PanneauRepository $panneauRepository,
        LigneRepository $ligneRepository
    ): Response {
        try {
            $panneaux = $panneauRepository->findAllWithRelations();

            $data = array_map(function (Panneau $panneau) use ($ligneRepository) {
                return [
                    'id' => $panneau->getId(),
                    'code' => $panneau->getCode(),
                    'slug' => $panneau->getSlug(),
                    'gpsLong' => $panneau->getGpsLong(),
                    'gpsLat' => $panneau->getGpsLat(),
                    'gpsConfirme' => $panneau->isGpsConfirme(),
                    'commune' => $panneau->getCommune(),
                    'gamme' => $panneau->getGamme(),
                    'trafic' => $panneau->getTrafic(),
                    'disponible' => $panneau->isDisponible(),
                    'vedette' => $panneau->isVedette(),
                    'actif' => $panneau->isActif(),
                    'tarifMensuel' => $panneau->getTarifMensuel(),
                    'surface' => $panneau->getSurface(),
                    'vignette' => $panneau->getVignette() ? [
                        'alt' => $panneau->getVignette()->getAlt(),
                        'path' => $panneau->getVignette()->getPath(),
                    ] : null,
                    'type' => $panneau->getType() ? [
                        'id' => $panneau->getType()->getId(),
                        'libelle' => $panneau->getType()->getLibelle(),
                    ] : null,
                    'sousType' => $panneau->getSousType() ? [
                        'id' => $panneau->getSousType()->getId(),
                        'libelle' => $panneau->getSousType()->getLibelle(),
                    ] : null,
                    'taille' => $panneau->getTaille() ? [
                        'id' => $panneau->getTaille()->getId(),
                        'libelle' => $panneau->getTaille()->getDimension(),
                        'dimension' => $panneau->getTaille()->getDimension(),
                    ] : null,
                    'localite' => $panneau->getLocalite() ? [
                        'id' => $panneau->getLocalite()->getId(),
                        'libelle' => $panneau->getLocalite()->getLibelle(),
                    ] : null,
                    'superficie' => $panneau->getSuperficie() ? [
                        'id' => $panneau->getSuperficie()->getId(),
                        'libelle' => $panneau->getSuperficie()->getLibelle(),
                    ] : null,
                    'orientation' => $panneau->getOrientation() ? [
                        'id' => $panneau->getOrientation()->getId(),
                        'libelle' => $panneau->getOrientation()->getLibelle(),
                    ] : null,
                    'substrat' => $panneau->getSubstrat() ? [
                        'id' => $panneau->getSubstrat()->getId(),
                        'libelle' => $panneau->getSubstrat()->getLibelle(),
                    ] : null,
                    'faces' => array_map(function (Face $face) use ($ligneRepository) {
                        $activeLignes = $ligneRepository->findActiveByFace($face->getId());

                        return [
                            'id' => $face->getId(),
                            'numFace' => $face->getNumFace(),
                            'etat' => $face->getEtat(),
                            'code' => $face->getCode(),
                            'prix' => $face->getPrix(),
                            'legende' => $face->getLegende(),
                            'imagePrincipale' => [
                                'alt' => $face->getImagePrincipale() ? $face->getImagePrincipale()->getAlt() : '',
                                'path' => $face->getImagePrincipale() ? $face->getImagePrincipale()->getPath() : '',
                            ],
                            'allReservationsEnCours' => array_map(function (Ligne $ligne) {
                                return [
                                    'dateDebut' => $ligne->getDateDebut()->format('Y-m-d'),
                                    'dateFin'   => $ligne->getDateFin()->format('Y-m-d'),
                                ];
                            }, $activeLignes),
                        ];
                    }, $panneau->getFaces()->toArray()),
                    'specification' => $panneau->getSpecification() ? [
                        'id' => $panneau->getSpecification()->getId(),
                        'libelle' => $panneau->getSpecification()->getLibelle(),
                    ] : null,
                    'zone' => $panneau->getZone(),
                    'localisation' => $panneau->getLocalisation(),
                ];
            }, $panneaux);

            $response = $this->responseData($data, 'group1', ['Content-Type' => 'application/json']);
        } catch (\Exception $exception) {
            $this->setMessage($exception->getMessage());
            $response = $this->response('[]');
        }

        return $response;
    }


    #[Route('/get/one/{id}', methods: ['GET'])]
    #[OA\Get(
        summary: "Obtenir un panneau par ID",
        description: "Retourne les détails complets d'un panneau à partir de son identifiant numérique."
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        required: true,
        description: "Identifiant unique du panneau",
        schema: new OA\Schema(type: 'integer', example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Panneau trouvé",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 200),
                new OA\Property(property: "message", type: "string", example: "Operation effectuée avec succes"),
                new OA\Property(property: "data", type: "object"),
                new OA\Property(property: "errors", type: "array", items: new OA\Items(type: "string"), example: []),
            ]
        )
    )]
    #[OA\Response(
        response: 300,
        description: "Panneau non trouvé",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "data", nullable: true, example: null),
                new OA\Property(property: "message", type: "string", example: "Cette ressource est inexistante"),
                new OA\Property(property: "status", type: "integer", example: 300),
            ]
        )
    )]
    #[OA\Tag(name: 'panneau')]
    public function getOne(?Panneau $panneau)
    {
        try {
            if ($panneau) {
                $response = $this->response($panneau);
            } else {
                $this->setMessage('Cette ressource est inexistante');
                $this->setStatusCode(300);
                $response = $this->response($panneau);
            }
        } catch (\Exception $exception) {
            $this->setMessage($exception->getMessage());
            $response = $this->response('[]');
        }

        return $response;
    }

    #[Route('/get/one/by/code/{code}', methods: ['GET'])]
    #[OA\Get(
        summary: "Obtenir un panneau par code",
        description: "Retourne les détails complets d'un panneau à partir de son code alphanumérique unique (ex: PAN-001)."
    )]
    #[OA\Parameter(
        name: 'code',
        in: 'path',
        required: true,
        description: "Code alphanumérique unique du panneau",
        schema: new OA\Schema(type: 'string', example: 'PAN-001')
    )]
    #[OA\Response(
        response: 200,
        description: "Panneau trouvé",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 200),
                new OA\Property(property: "message", type: "string", example: "Operation effectuée avec succes"),
                new OA\Property(property: "data", type: "object"),
                new OA\Property(property: "errors", type: "array", items: new OA\Items(type: "string"), example: []),
            ]
        )
    )]
    #[OA\Response(
        response: 300,
        description: "Panneau non trouvé pour ce code",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 200),
                new OA\Property(property: "message", type: "string", example: "Cette ressource est inexistante"),
                new OA\Property(property: "data", type: "array", items: new OA\Items(), example: []),
                new OA\Property(property: "errors", type: "array", items: new OA\Items(type: "string"), example: []),
            ]
        )
    )]
    #[OA\Tag(name: 'panneau')]
    public function getOneByCode(PanneauRepository $panneauRepository, string $code)
    {
        try {
            $decoded = rawurldecode($code);
            $panneau = $panneauRepository->findOneByCodeOrSlug($decoded);
            if ($panneau) {
                $response = $this->responseData($panneau, 'group1', ['Content-Type' => 'application/json']);
            } else {
                $this->setMessage('Cette ressource est inexistante');
                $this->setStatusCode(300);
                $response = $this->responseData([], 'group1', ['Content-Type' => 'application/json']);
            }
        } catch (\Exception $exception) {
            $this->setMessage($exception->getMessage());
            $response = $this->response('[]');
        }

        return $response;
    }

    #[Route('/get/one/by/slug/{slug}', methods: ['GET'])]
    #[OA\Get(
        summary: "Obtenir un panneau par slug",
        description: "Retourne les détails complets d'un panneau à partir de son slug URL (ex: ivc-a-003). Endpoint public."
    )]
    #[OA\Parameter(
        name: 'slug',
        in: 'path',
        required: true,
        schema: new OA\Schema(type: 'string', example: 'ivc-a-003')
    )]
    #[OA\Response(response: 200, description: "Panneau trouvé")]
    #[OA\Tag(name: 'panneau')]
    public function getOneBySlug(PanneauRepository $panneauRepository, string $slug): Response
    {
        return $this->getOneByCode($panneauRepository, $slug);
    }


    #[Route('/create', methods: ['POST'])]
    #[OA\Post(
        summary: "Créer un nouveau panneau avec ses faces",
        description: "Crée un panneau publicitaire complet avec ses faces associées. Chaque face peut avoir jusqu'à 4 images (principale + 3 secondaires). Les faces sont envoyées sous forme de tableau `lignes[]` avec les fichiers images correspondants.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: "multipart/form-data",
                schema: new OA\Schema(
                    required: ['gpsLat', 'gpsLong', 'type', 'localite', 'taille', 'superficie', 'orientation', 'substrat', 'specification', 'code', 'userUpdate'],
                    properties: [
                        new OA\Property(property: "gpsLat", type: "string", description: "Latitude GPS", example: "5.3600"),
                        new OA\Property(property: "gpsLong", type: "string", description: "Longitude GPS", example: "-4.0083"),
                        new OA\Property(property: "type", type: "integer", description: "ID du type de panneau", example: 1),
                        new OA\Property(property: "illumination", type: "integer", description: "ID de l'illumination", example: 2),
                        new OA\Property(property: "specification", type: "integer", description: "ID de la spécification", example: 1),
                        new OA\Property(property: "soustype", type: "integer", description: "ID du sous-type", example: 3),
                        new OA\Property(property: "substrat", type: "integer", description: "ID du substrat", example: 1),
                        new OA\Property(property: "localite", type: "integer", description: "ID de la localité", example: 4),
                        new OA\Property(property: "taille", type: "integer", description: "ID de la taille", example: 2),
                        new OA\Property(property: "superficie", type: "integer", description: "ID de la superficie", example: 1),
                        new OA\Property(property: "orientation", type: "integer", description: "ID de l'orientation", example: 3),
                        new OA\Property(property: "localisation", type: "string", description: "Description de la localisation", example: "Abidjan, Cocody Riviera 2"),
                        new OA\Property(property: "zone", type: "string", description: "ID ou code de la zone géographique", example: "1"),
                        new OA\Property(property: "code", type: "string", description: "Code unique du panneau", example: "IVC A 003"),
                        new OA\Property(property: "slug", type: "string", nullable: true, description: "Slug URL unique (dérivé automatiquement du code si omis)", example: "ivc-a-003"),
                        new OA\Property(property: "commune", type: "string", nullable: true, description: "Commune (ex. Plateau, Cocody)", example: "Plateau"),
                        new OA\Property(property: "gamme", type: "string", nullable: true, description: "Gamme du panneau (ex. SuperSign)", example: "SuperSign"),
                        new OA\Property(property: "trafic", type: "integer", nullable: true, description: "Trafic moyen journalier", example: 85000),
                        new OA\Property(property: "gpsConfirme", type: "boolean", description: "Position GPS confirmée", example: true),
                        new OA\Property(property: "disponible", type: "boolean", nullable: true, description: "Forcer la disponibilité (laisser vide pour calcul automatique)"),
                        new OA\Property(property: "vedette", type: "boolean", description: "Mettre en avant sur l'accueil", example: false),
                        new OA\Property(property: "actif", type: "boolean", description: "Afficher sur le site public", example: true),
                        new OA\Property(property: "tarifMensuel", type: "number", nullable: true, description: "Tarif mensuel indicatif en FCFA", example: 1960000),
                        new OA\Property(property: "surface", type: "number", nullable: true, description: "Surface en m² (calculée depuis taille si omise)", example: 60),
                        new OA\Property(property: "vignette", type: "string", format: "binary", description: "Image vignette de la carte (optionnelle)"),
                        new OA\Property(property: "userUpdate", type: "integer", description: "ID de l'utilisateur qui crée", example: 1),
                        new OA\Property(
                            property: "lignes",
                            type: "array",
                            description: "Liste des faces du panneau",
                            items: new OA\Items(
                                type: "object",
                                properties: [
                                    new OA\Property(property: "imagePrincipale", type: "string", format: "binary", description: "Photo principale de la face"),
                                    new OA\Property(property: "imageSecondaire1", type: "string", format: "binary", description: "Photo secondaire 1"),
                                    new OA\Property(property: "imageSecondaire2", type: "string", format: "binary", description: "Photo secondaire 2"),
                                    new OA\Property(property: "imageSecondaire3", type: "string", format: "binary", description: "Photo secondaire 3"),
                                    new OA\Property(property: "prix", type: "number", description: "Prix de la face en FCFA", example: 1500000),
                                    new OA\Property(property: "numFace", type: "string", description: "Numéro ou lettre de la face (1, 2, A, B)", example: "A"),
                                    new OA\Property(property: "code", type: "string", description: "Code de la face", example: "IVCA003-A"),
                                    new OA\Property(property: "legende", type: "string", nullable: true, description: "Légende de la face", example: "Face A : arrivée du pont FHB"),
                                ]
                            ),
                        ),
                    ],
                    type: "object"
                )
            )
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Panneau créé avec succès",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 200),
                new OA\Property(property: "message", type: "string", example: "Operation effectuée avec succes"),
                new OA\Property(
                    property: "data",
                    type: "object",
                    properties: [
                        new OA\Property(property: "id", type: "integer", example: 10),
                        new OA\Property(property: "code", type: "string", example: "PAN-001"),
                        new OA\Property(property: "gpsLat", type: "string", example: "5.3600"),
                        new OA\Property(property: "gpsLong", type: "string", example: "-4.0083"),
                        new OA\Property(property: "faces", type: "array", items: new OA\Items(type: "object")),
                    ]
                ),
                new OA\Property(property: "errors", type: "array", items: new OA\Items(type: "string"), example: []),
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: "Données invalides ou champs manquants",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 400),
                new OA\Property(property: "message", type: "string", example: "Validation failed"),
                new OA\Property(property: "errors", type: "array", items: new OA\Items(type: "string"), example: ["Le code est obligatoire."]),
            ]
        )
    )]
    #[OA\Response(
        response: 500,
        description: "Erreur lors de la création (ex: type ou localité invalide)",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 400),
                new OA\Property(property: "message", type: "string", example: "Requête invalide"),
                new OA\Property(property: "errors", type: "object", properties: [
                    new OA\Property(property: "message", type: "string", example: "Une erreur est survenue lors de la création du panneau."),
                    new OA\Property(property: "error", type: "string", example: "Call to a member function getId() on null"),
                ]),
                new OA\Property(property: "data", nullable: true, example: null),
            ]
        )
    )]
    #[OA\Tag(name: 'panneau')]
    public function create(
        Request $request,
        PanneauRepository $panneauRepository,
        TypeRepository $typeRepository,
        IlluminationRepository $illuminationRepository,
        SousTypeRepository $sousTypeRepository,
        SubstratRepository $substratRepository,
        LocaliteRepository $localiteRepository,
        TailleRepository $tailleRepository,
        SuperficieRepository $superficieRepository,
        OrientationRepository $orientationRepository,
        UserRepository $userRepository,
        SpecificationRepository $specificationRepository,
        ZoneRepository $zoneRepository,
        Utils $utils,
    ): Response {
        try {
            $names = 'document_' . '01';
            $filePrefix  = str_slug($names);
            $filePath = $this->getUploadDir(self::UPLOAD_PATH, true);

            $json = json_decode($request->getContent(), true);
            $param = static fn (string $key, mixed $default = null): mixed => (is_array($json) && array_key_exists($key, $json))
                ? $json[$key]
                : $request->get($key, $default);

            $panneau = new Panneau();

            $code = trim((string) ($param('code') ?? ''));
            $panneau->setCode($code);

            $rawSlug = $param('slug');
            $slugBase = ($rawSlug !== null && trim((string) $rawSlug) !== '') ? (string) $rawSlug : $code;
            if ($slugBase !== '') {
                $panneau->setSlug($panneauRepository->generateUniqueSlug($slugBase));
            }

            $panneau->setGpsLat($param('gpsLat') ?? $param('gpslat'));
            $panneau->setGpsLong($param('gpsLong') ?? $param('gpslong'));

            if ($param('specification')) {
                $panneau->setSpecification($specificationRepository->find($param('specification')));
            }
            if ($param('type')) {
                $panneau->setType($typeRepository->find($param('type')));
            }
            if ($param('illumination')) {
                $panneau->setIllumination($illuminationRepository->find($param('illumination')));
            }
            $sousTypeId = $param('soustype') ?? $param('sousType');
            if ($sousTypeId) {
                $panneau->setSousType($sousTypeRepository->find($sousTypeId));
            }
            if ($param('substrat')) {
                $panneau->setSubstrat($substratRepository->find($param('substrat')));
            }
            if ($param('localite')) {
                $panneau->setLocalite($localiteRepository->find($param('localite')));
            }
            if ($param('taille')) {
                $panneau->setTaille($tailleRepository->find($param('taille')));
            }
            if ($param('superficie')) {
                $panneau->setSuperficie($superficieRepository->find($param('superficie')));
            }
            if ($param('orientation')) {
                $panneau->setOrientation($orientationRepository->find($param('orientation')));
            }

            $zoneVal = $param('zone');
            if ($zoneVal !== null && $zoneVal !== '') {
                $panneau->setZone($this->resolveZone($zoneVal, $zoneRepository));
            }

            $panneau->setLocalisation($param('localisation'));
            $panneau->setCommune($param('commune') !== null ? (string) $param('commune') : null);
            $panneau->setGamme($param('gamme') !== null ? (string) $param('gamme') : null);
            $panneau->setTrafic($this->parseNullableInt($param('trafic')));
            $panneau->setTarifMensuel($this->parseNullableFloat($param('tarifMensuel')));
            $panneau->setSurface($this->parseNullableFloat($param('surface')));

            if ($param('gpsConfirme') !== null && $param('gpsConfirme') !== '') {
                $panneau->setGpsConfirme($this->parseBool($param('gpsConfirme'), true));
            }
            if ($param('disponible') !== null && $param('disponible') !== '' && $param('disponible') !== 'auto') {
                $panneau->setDisponible($this->parseBool($param('disponible'), true));
            }
            if ($param('vedette') !== null && $param('vedette') !== '') {
                $panneau->setVedette($this->parseBool($param('vedette'), false));
            }
            if ($param('actif') !== null && $param('actif') !== '') {
                $panneau->setActif($this->parseBool($param('actif'), true));
            }

            $vignetteFile = $request->files->get('vignette');
            if ($vignetteFile) {
                $vignetteFichier = $utils->sauvegardeFichier($filePath, $filePrefix, $vignetteFile, self::UPLOAD_PATH);
                if ($vignetteFichier) {
                    $panneau->setVignette($vignetteFichier);
                }
            }

            $actor = $param('userUpdate') ? $this->userRepository->find($param('userUpdate')) : null;
            $panneau->setCreatedBy($actor);
            $panneau->setUpdatedBy($actor);
            $panneau->setCreatedAtValue();
            $panneau->setUpdatedAt();

            $facesData = $param('lignes') ?? [];
            $uploadedFiles = $request->files->get('lignes');

            if (is_array($facesData)) {
                foreach ($facesData as $index => $faceData) {
                    if (!is_array($faceData)) {
                        continue;
                    }
                    $newFace = new Face();
                    $newFace
                        ->setNumFace((string) ($faceData['numFace'] ?? ''))
                        ->setCode((string) ($faceData['code'] ?? ''))
                        ->setPrix((string) ($faceData['prix'] ?? '0'))
                        ->setLegende(isset($faceData['legende']) && $faceData['legende'] !== null ? (string) $faceData['legende'] : null);

                    if (isset($uploadedFiles[$index])) {
                        $fileKeys = [
                            'imagePrincipale',
                            'imageSecondaire1',
                            'imageSecondaire2',
                            'imageSecondaire3',
                        ];

                        foreach ($fileKeys as $key) {
                            if (!empty($uploadedFiles[$index][$key])) {
                                $uploadedFile = $uploadedFiles[$index][$key];
                                $fichier = $utils->sauvegardeFichier($filePath, $filePrefix, $uploadedFile, self::UPLOAD_PATH);
                                if ($fichier) {
                                    $setter = 'set' . ucfirst($key);
                                    $newFace->$setter($fichier);
                                }
                            }
                        }
                    }

                    $newFace->setCreatedBy($actor);
                    $newFace->setUpdatedBy($actor);
                    $newFace->setCreatedAtValue();
                    $newFace->setUpdatedAt();

                    $panneau->addFace($newFace);
                }
            }

            $errorResponse = $this->errorResponse($panneau);
            if ($errorResponse !== null) {
                return $errorResponse;
            }

            $panneauRepository->add($panneau, true);
        } catch (\Throwable $th) {
            return $this->respondBadRequest(
                [
                    'message' => 'Une erreur est survenue lors de la création du panneau.',
                    'error' => $th->getMessage()
                ]
            );
        }

        return $this->responseData($panneau, 'group1', ['Content-Type' => 'application/json']);
    }


    #[Route('/update/{id}', methods: ['PUT', 'POST'])]
    #[OA\Post(
        summary: "Modifier un panneau existant",
        description: "Met à jour les informations d'un panneau publicitaire identifié par son ID. Ne modifie pas les faces associées (utilisez /api/face/update/{id} pour cela).",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: "multipart/form-data",
                schema: new OA\Schema(
                    properties: [
                        new OA\Property(property: "gpslat", type: "string", description: "Latitude GPS", example: "5.3600"),
                        new OA\Property(property: "gpslong", type: "string", description: "Longitude GPS", example: "-4.0083"),
                        new OA\Property(property: "type", type: "integer", description: "ID du type de panneau", example: 1),
                        new OA\Property(property: "specification", type: "integer", description: "ID de la spécification", example: 1),
                        new OA\Property(property: "illumination", type: "integer", description: "ID de l'illumination", example: 2),
                        new OA\Property(property: "soustype", type: "integer", description: "ID du sous-type", example: 3),
                        new OA\Property(property: "substrat", type: "integer", description: "ID du substrat", example: 1),
                        new OA\Property(property: "localite", type: "integer", description: "ID de la localité", example: 4),
                        new OA\Property(property: "taille", type: "integer", description: "ID de la taille", example: 2),
                        new OA\Property(property: "superficie", type: "integer", description: "ID de la superficie", example: 1),
                        new OA\Property(property: "orientation", type: "integer", description: "ID de l'orientation", example: 3),
                        new OA\Property(property: "code", type: "string", description: "Code du panneau", example: "IVC A 003"),
                        new OA\Property(property: "slug", type: "string", nullable: true, example: "ivc-a-003"),
                        new OA\Property(property: "commune", type: "string", nullable: true, example: "Plateau"),
                        new OA\Property(property: "gamme", type: "string", nullable: true, example: "SuperSign"),
                        new OA\Property(property: "trafic", type: "integer", nullable: true, example: 85000),
                        new OA\Property(property: "gpsConfirme", type: "boolean", example: true),
                        new OA\Property(property: "disponible", type: "boolean", nullable: true),
                        new OA\Property(property: "vedette", type: "boolean", example: false),
                        new OA\Property(property: "actif", type: "boolean", example: true),
                        new OA\Property(property: "tarifMensuel", type: "number", nullable: true, example: 1960000),
                        new OA\Property(property: "surface", type: "number", nullable: true, example: 60),
                        new OA\Property(property: "vignette", type: "string", format: "binary"),
                        new OA\Property(property: "zone", type: "string", example: "1"),
                        new OA\Property(property: "localisation", type: "string", example: "Abidjan, Cocody"),
                        new OA\Property(property: "userUpdate", type: "integer", description: "ID de l'utilisateur qui effectue la modification", example: 1),
                    ],
                    type: "object"
                )
            )
        )
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        required: true,
        description: "Identifiant unique du panneau à modifier",
        schema: new OA\Schema(type: 'integer', example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Panneau modifié avec succès",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 200),
                new OA\Property(property: "message", type: "string", example: "Operation effectuée avec succes"),
                new OA\Property(property: "data", type: "object"),
                new OA\Property(property: "errors", type: "array", items: new OA\Items(type: "string"), example: []),
            ]
        )
    )]
    #[OA\Response(
        response: 400,
        description: "Données invalides",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "code", type: "integer", example: 400),
                new OA\Property(property: "message", type: "string", example: "Validation failed"),
                new OA\Property(property: "errors", type: "array", items: new OA\Items(type: "string"), example: ["Le code est obligatoire."]),
            ]
        )
    )]
    #[OA\Response(
        response: 300,
        description: "Panneau non trouvé",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "data", nullable: true, example: null),
                new OA\Property(property: "message", type: "string", example: "Cette ressource est inexistante"),
                new OA\Property(property: "status", type: "integer", example: 300),
            ]
        )
    )]
    #[OA\Tag(name: 'panneau')]
    public function update(
        Request $request,
        ?Panneau $panneau,
        PanneauRepository $panneauRepository,
        TypeRepository $typeRepository,
        IlluminationRepository $illuminationRepository,
        SousTypeRepository $sousTypeRepository,
        SubstratRepository $substratRepository,
        LocaliteRepository $localiteRepository,
        TailleRepository $tailleRepository,
        SuperficieRepository $superficieRepository,
        OrientationRepository $orientationRepository,
        SpecificationRepository $specificationRepository,
        ZoneRepository $zoneRepository,
        UserRepository $userRepository,
        Utils $utils
    ): Response {
        try {
            $json = json_decode($request->getContent(), true);
            $hasParam = static fn (string $key): bool => (is_array($json) && array_key_exists($key, $json))
                || $request->request->has($key)
                || $request->query->has($key);
            $param = static fn (string $key, mixed $default = null): mixed => (is_array($json) && array_key_exists($key, $json))
                ? $json[$key]
                : $request->get($key, $default);

            if ($panneau !== null) {
                if ($hasParam('code') && trim((string) $param('code')) !== '') {
                    $panneau->setCode(trim((string) $param('code')));
                }

                if ($hasParam('slug')) {
                    $rawSlug = trim((string) ($param('slug') ?? ''));
                    $slugSource = $rawSlug !== '' ? $rawSlug : (string) $panneau->getCode();
                    if ($slugSource !== '') {
                        $panneau->setSlug($panneauRepository->generateUniqueSlug($slugSource, $panneau->getId()));
                    }
                } elseif ($panneau->getCode() && !$panneau->getSlug()) {
                    $panneau->setSlug($panneauRepository->generateUniqueSlug($panneau->getCode(), $panneau->getId()));
                }

                if ($hasParam('gpsLat') || $hasParam('gpslat')) {
                    $panneau->setGpsLat($param('gpsLat') ?? $param('gpslat'));
                }
                if ($hasParam('gpsLong') || $hasParam('gpslong')) {
                    $panneau->setGpsLong($param('gpsLong') ?? $param('gpslong'));
                }
                if ($hasParam('specification') && $param('specification') !== null && $param('specification') !== '') {
                    $panneau->setSpecification($specificationRepository->find($param('specification')));
                }
                if ($hasParam('type') && $param('type') !== null && $param('type') !== '') {
                    $panneau->setType($typeRepository->find($param('type')));
                }
                if ($hasParam('illumination') && $param('illumination') !== null && $param('illumination') !== '') {
                    $panneau->setIllumination($illuminationRepository->find($param('illumination')));
                }
                if ($hasParam('soustype') || $hasParam('sousType')) {
                    $stVal = $param('soustype') ?? $param('sousType');
                    if ($stVal !== null && $stVal !== '') {
                        $panneau->setSousType($sousTypeRepository->find($stVal));
                    }
                }
                if ($hasParam('substrat') && $param('substrat') !== null && $param('substrat') !== '') {
                    $panneau->setSubstrat($substratRepository->find($param('substrat')));
                }
                if ($hasParam('localite') && $param('localite') !== null && $param('localite') !== '') {
                    $panneau->setLocalite($localiteRepository->find($param('localite')));
                }
                if ($hasParam('taille') && $param('taille') !== null && $param('taille') !== '') {
                    $panneau->setTaille($tailleRepository->find($param('taille')));
                }
                if ($hasParam('superficie') && $param('superficie') !== null && $param('superficie') !== '') {
                    $panneau->setSuperficie($superficieRepository->find($param('superficie')));
                }
                if ($hasParam('orientation') && $param('orientation') !== null && $param('orientation') !== '') {
                    $panneau->setOrientation($orientationRepository->find($param('orientation')));
                }
                if ($hasParam('zone')) {
                    $zoneVal = $param('zone');
                    $panneau->setZone(($zoneVal !== null && $zoneVal !== '') ? $this->resolveZone($zoneVal, $zoneRepository) : null);
                }
                if ($hasParam('localisation')) {
                    $panneau->setLocalisation($param('localisation'));
                }
                if ($hasParam('commune')) {
                    $panneau->setCommune($param('commune') !== null ? (string) $param('commune') : null);
                }
                if ($hasParam('gamme')) {
                    $panneau->setGamme($param('gamme') !== null ? (string) $param('gamme') : null);
                }
                if ($hasParam('trafic')) {
                    $panneau->setTrafic($this->parseNullableInt($param('trafic')));
                }
                if ($hasParam('tarifMensuel')) {
                    $panneau->setTarifMensuel($this->parseNullableFloat($param('tarifMensuel')));
                }
                if ($hasParam('surface')) {
                    $panneau->setSurface($this->parseNullableFloat($param('surface')));
                }
                if ($hasParam('gpsConfirme') && $param('gpsConfirme') !== '') {
                    $panneau->setGpsConfirme($this->parseBool($param('gpsConfirme'), true));
                }
                if ($hasParam('disponible')) {
                    $dispVal = $param('disponible');
                    if ($dispVal === null || $dispVal === '' || $dispVal === 'auto') {
                        $panneau->setDisponible(null);
                    } else {
                        $panneau->setDisponible($this->parseBool($dispVal, true));
                    }
                }
                if ($hasParam('vedette') && $param('vedette') !== '') {
                    $panneau->setVedette($this->parseBool($param('vedette'), false));
                }
                if ($hasParam('actif') && $param('actif') !== '') {
                    $panneau->setActif($this->parseBool($param('actif'), true));
                }

                $vignetteFile = $request->files->get('vignette');
                if ($vignetteFile) {
                    $filePrefix = str_slug('document_01');
                    $filePath = $this->getUploadDir(self::UPLOAD_PATH, true);
                    $vignetteFichier = $utils->sauvegardeFichier($filePath, $filePrefix, $vignetteFile, self::UPLOAD_PATH);
                    if ($vignetteFichier) {
                        $panneau->setVignette($vignetteFichier);
                    }
                }

                $actor = $param('userUpdate') ? $this->userRepository->find($param('userUpdate')) : null;
                if ($actor !== null) {
                    $panneau->setUpdatedBy($actor);
                }
                $panneau->setUpdatedAt();

                $errorResponse = $this->errorResponse($panneau);
                if ($errorResponse !== null) {
                    return $errorResponse;
                }

                $panneauRepository->add($panneau, true);

                $response = $this->responseData($panneau, 'group1', ['Content-Type' => 'application/json']);
            } else {
                $this->setMessage("Cette ressource est inexistante");
                $this->setStatusCode(300);
                $response = $this->response('[]');
            }
        } catch (\Exception $exception) {
            $this->setMessage($exception->getMessage());
            $response = $this->response('[]');
        }
        return $response;
    }


    #[Route('/delete/{id}', methods: ['DELETE'])]
    #[OA\Delete(
        summary: "Supprimer un panneau",
        description: "Supprime définitivement un panneau et ses faces associées à partir de son identifiant."
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        required: true,
        description: "Identifiant unique du panneau à supprimer",
        schema: new OA\Schema(type: 'integer', example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Panneau supprimé avec succès",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "data", nullable: true, example: null),
                new OA\Property(property: "message", type: "string", example: "Operation effectuées avec success"),
                new OA\Property(property: "status", type: "integer", example: 200),
            ]
        )
    )]
    #[OA\Response(
        response: 300,
        description: "Panneau non trouvé",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "data", nullable: true, example: null),
                new OA\Property(property: "message", type: "string", example: "Cette ressource est inexistante"),
                new OA\Property(property: "status", type: "integer", example: 300),
            ]
        )
    )]
    #[OA\Tag(name: 'panneau')]
    public function delete(Request $request, Panneau $panneau, PanneauRepository $villeRepository): Response
    {
        try {
            if ($panneau != null) {
                $villeRepository->remove($panneau, true);
                $this->setMessage("Operation effectuées avec success");
                $response = $this->response($panneau);
            } else {
                $this->setMessage("Cette ressource est inexistante");
                $this->setStatusCode(300);
                $response = $this->response('[]');
            }
        } catch (\Exception $exception) {
            $this->setMessage("");
            $response = $this->response('[]');
        }
        return $response;
    }

    #[Route('/delete/all', methods: ['DELETE'])]
    #[OA\Delete(
        summary: "Supprimer plusieurs panneaux",
        description: "Supprime une liste de panneaux en passant leurs IDs dans le corps de la requête.",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: "ids",
                        type: "array",
                        description: "Liste des IDs panneaux à supprimer",
                        items: new OA\Items(
                            type: "object",
                            properties: [new OA\Property(property: "id", type: "integer", example: 1)]
                        ),
                        example: [["id" => 1], ["id" => 2]]
                    ),
                ]
            )
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Panneaux supprimés avec succès",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "data", type: "string", example: "[]"),
                new OA\Property(property: "message", type: "string", example: "Operation effectuées avec success"),
                new OA\Property(property: "status", type: "integer", example: 200),
            ]
        )
    )]
    #[OA\Tag(name: 'panneau')]
    public function deleteAll(Request $request, PanneauRepository $villeRepository): Response
    {
        try {
            $data = json_decode($request->getContent());

            foreach ($request->get('ids') as $key => $value) {
                $panneau = $villeRepository->find($value['id']);

                if ($panneau != null) {
                    $villeRepository->remove($panneau);
                }
            }
            $this->setMessage("Operation effectuées avec success");
            $response = $this->response('[]');
        } catch (\Exception $exception) {
            $this->setMessage("");
            $response = $this->response('[]');
        }
        return $response;
    }

    private function resolveZone(mixed $zoneVal, ZoneRepository $zoneRepository): ?\App\Entity\Zone
    {
        if ($zoneVal instanceof \App\Entity\Zone) {
            return $zoneVal;
        }
        if (is_array($zoneVal) && isset($zoneVal['id'])) {
            return $zoneRepository->find($zoneVal['id']);
        }
        $raw = trim((string) $zoneVal);
        if ($raw === '') {
            return null;
        }
        if (ctype_digit($raw)) {
            $byId = $zoneRepository->find((int) $raw);
            if ($byId !== null) {
                return $byId;
            }
        }

        return $zoneRepository->findOneBy(['code' => $raw])
            ?? $zoneRepository->findOneBy(['libelle' => $raw]);
    }

    private function parseBool(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value !== 0;
        }
        $str = strtolower(trim((string) $value));
        if (in_array($str, ['1', 'true', 'yes', 'oui', 'on'], true)) {
            return true;
        }
        if (in_array($str, ['0', 'false', 'no', 'non', 'off'], true)) {
            return false;
        }

        return $default;
    }

    private function parseNullableInt(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $cleaned = preg_replace('/\s+/', '', (string) $value);

        return is_numeric($cleaned) ? (int) $cleaned : null;
    }

    private function parseNullableFloat(mixed $value): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $cleaned = str_replace(',', '.', (string) preg_replace('/\s+/', '', (string) $value));

        return is_numeric($cleaned) ? (float) $cleaned : null;
    }
}
