<?php

namespace App\Gestion\UI\Http;

use App\Entity\Admin;
use App\Entity\User;
use App\Gestion\Application\Port\Utilisateur;
use App\Gestion\UI\Http\Payload;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/** Socle des contrôleurs du backoffice : utilisateur courant, pagination, corps de requête, téléchargements. */
abstract class GestionController extends AbstractController
{
    protected function utilisateur(): Utilisateur
    {
        $u = $this->getUser();
        if (!$u instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $p = $u->getPersonne();
        $nom = $p instanceof Admin ? trim($p->getPrenoms().' '.$p->getNom()) : $u->getEmail();

        return new Utilisateur((int) $u->getId(), (string) $u->getEmail(), (string) $nom, $u->getRoles());
    }

    protected function payload(Request $r): Payload
    {
        if (str_starts_with((string) $r->headers->get('Content-Type'), 'application/json')) {
            return new Payload($r->toArray());
        }

        return new Payload($r->request->all());
    }

    /** @return array{0:int,1:int} page, taille */
    protected function pagination(Request $r): array
    {
        return [max(1, $r->query->getInt('page', 1)), max(1, min(200, $r->query->getInt('pageSize', 20)))];
    }

    /** @param array{items:list<object>, count:int} $res */
    protected function page(array $res, callable $presenter): JsonResponse
    {
        return $this->json(['count' => $res['count'], 'results' => array_map($presenter, $res['items'])]);
    }

    protected function jour(Request $r, string $cle = 'date'): \DateTimeImmutable
    {
        $v = $r->query->get($cle);

        return $v ? Payload::parseDate((string) $v, $cle) : new \DateTimeImmutable('today');
    }

    private const MIME = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pdf' => 'application/pdf',
    ];

    /** Renvoie un document généré en pièce jointe puis supprime le fichier temporaire. */
    protected function fichier(string $chemin, string $nom): Response
    {
        $contenu = (string) file_get_contents($chemin);
        @unlink($chemin);
        $rep = new Response($contenu);
        $rep->headers->set('Content-Type', self::MIME[strtolower(pathinfo($nom, PATHINFO_EXTENSION))] ?? 'application/octet-stream');
        $rep->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $nom, preg_replace('/[^\x20-\x7e]/', '_', $nom)));
        $rep->headers->set('Access-Control-Expose-Headers', 'Content-Disposition');

        return $rep;
    }

    protected function televerse(Request $r, string $cle): UploadedFile
    {
        $f = $r->files->get($cle);
        if (!$f instanceof UploadedFile || !$f->isValid()) {
            throw new \App\Gestion\Domain\Exception\DomainException(sprintf('Fichier « %s » manquant ou invalide.', $cle), 'validation');
        }
        if ($f->getSize() > 8 * 1024 * 1024) {
            throw new \App\Gestion\Domain\Exception\DomainException('Fichier trop volumineux (8 Mo maximum).', 'fichier_trop_gros');
        }

        return $f;
    }
}
