<?php

namespace App\Referentiel\UI\Http\Controller;

use App\Shared\UI\Http\ApiController;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Routing\Attribute\Route;

/**
 * CRUD commun des données de référence (libellé + code, ou dimension + code pour les tailles…).
 *
 * Chaque donnée de référence = une sous-classe de quelques lignes qui déclare :
 *  - le préfixe de route (#[Route('/api/taille')]),
 *  - l'entité Doctrine et les champs éditables.
 * Les URL et le format de réponse historiques sont conservés (le site public en dépend).
 */
abstract class AbstractReferentielController extends ApiController
{
    /** @return class-string */
    abstract protected function entite(): string;

    /** @return list<string> propriétés éditables, lues dans le corps de la requête */
    protected function champs(): array
    {
        return ['libelle', 'code'];
    }

    #[Route('/', methods: ['GET'])]
    #[OA\Get(summary: 'Lister les valeurs', description: 'Retourne la liste complète de cette donnée de référence.')]
    public function index(): Response
    {
        try {
            return $this->responseData($this->repo()->findAll(), 'group1', ['Content-Type' => 'application/json']);
        } catch (\Exception) {
            $this->setMessage('');

            return $this->response('[]');
        }
    }

    #[Route('/get/one/{id}', methods: ['GET'])]
    #[OA\Get(summary: 'Détail d\'une valeur')]
    public function getOne(int $id): Response
    {
        $objet = $this->repo()->find($id);
        if ($objet === null) {
            $this->setMessage('Cette ressource est inexistante');
            $this->setStatusCode(300);
        }

        return $this->response($objet);
    }

    #[Route('/create', methods: ['POST'])]
    #[OA\Post(summary: 'Créer une valeur', description: 'Corps multipart/form-data : champs de la donnée + userUpdate.')]
    public function create(Request $request): Response
    {
        $classe = $this->entite();
        $objet = new $classe();
        $this->remplir($objet, $request);
        $objet->setCreatedBy($this->userRepository->find($request->request->get('userUpdate')));
        $objet->setUpdatedBy($this->userRepository->find($request->request->get('userUpdate')));
        $objet->setCreatedAtValue(new \DateTime());
        $objet->setUpdatedAt(new \DateTime());

        if (($erreur = $this->errorResponse($objet)) !== null) {
            return $erreur;
        }
        $this->em->persist($objet);
        $this->em->flush();

        return $this->responseData($objet, 'group1', ['Content-Type' => 'application/json']);
    }

    #[Route('/update/{id}', requirements: ['id' => '\d+'], methods: ['PUT', 'POST'])]
    #[OA\Post(summary: 'Modifier une valeur')]
    public function update(Request $request, int $id): Response
    {
        $objet = $this->repo()->find($id);
        if ($objet === null) {
            $this->setMessage('Cette ressource est inexistante');
            $this->setStatusCode(300);

            return $this->response('[]');
        }
        $this->remplir($objet, $request);
        $objet->setUpdatedBy($this->userRepository->find($request->request->get('userUpdate')));
        $objet->setUpdatedAt(new \DateTime());

        if (($erreur = $this->errorResponse($objet)) !== null) {
            return $erreur;
        }
        $this->em->persist($objet);
        $this->em->flush();

        return $this->responseData($objet, 'group1', ['Content-Type' => 'application/json']);
    }

    #[Route('/delete/all', methods: ['DELETE'])]
    #[OA\Delete(summary: 'Supprimer plusieurs valeurs', description: 'Corps : {"ids": [{"id": 1}, {"id": 2}]}.')]
    public function deleteAll(Request $request): Response
    {
        try {
            $ids = $request->getPayload()->all('ids') ?: (array) $request->get('ids');
            foreach ($ids as $ligne) {
                if (($objet = $this->repo()->find($ligne['id'] ?? 0)) !== null) {
                    $this->em->remove($objet);
                }
            }
            $this->em->flush();
            $this->setMessage('Operation effectuées avec success');
        } catch (\Exception) {
            $this->setMessage('');
        }

        return $this->response('[]');
    }

    #[Route('/delete/{id}', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Delete(summary: 'Supprimer une valeur')]
    public function delete(int $id): Response
    {
        try {
            $objet = $this->repo()->find($id);
            if ($objet === null) {
                $this->setMessage('Cette ressource est inexistante');
                $this->setStatusCode(300);

                return $this->response('[]');
            }
            $this->em->remove($objet);
            $this->em->flush();
            $this->setMessage('Operation effectuées avec success');

            return $this->response($objet);
        } catch (\Exception) {
            $this->setMessage('');

            return $this->response('[]');
        }
    }

    private function repo(): \Doctrine\ORM\EntityRepository
    {
        return $this->em->getRepository($this->entite());
    }

    private function remplir(object $objet, Request $request): void
    {
        $accesseur = PropertyAccess::createPropertyAccessor();
        foreach ($this->champs() as $champ) {
            $accesseur->setValue($objet, $champ, $request->request->get($champ));
        }
    }
}
