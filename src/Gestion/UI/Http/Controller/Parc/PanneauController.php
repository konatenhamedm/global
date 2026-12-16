<?php

namespace App\Gestion\UI\Http\Controller\Parc;

use App\Gestion\UI\Http\GestionController;
use App\Gestion\Application\Panneau\DefinirFichePanneau;
use App\Gestion\Application\Panneau\DefinirPhotoPanneau;
use App\Gestion\Application\Panneau\EnregistrerPanneau;
use App\Gestion\Application\Panneau\ImporterFichesPanneaux;
use App\Gestion\Application\Query\ConsultationParc;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Infrastructure\Document\LecteurTableur;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/gestion')]
#[IsGranted('ROLE_STAFF')]
final class PanneauController extends GestionController
{
    public function __construct(private readonly ConsultationParc $q)
    {
    }

    #[Route('/panneaux', methods: ['GET'])]
    public function lister(Request $r): JsonResponse
    {
        [$page, $taille] = $this->pagination($r);
        $res = $this->q->panneaux($r->query->get('q') ?: null, $r->query->get('reseau') ?: null, $r->query->get('etat') ?: null, $this->jour($r), $page, $taille);
        if (!$this->isGranted('ROLE_DIRECTION')) { // les coûts internes sont réservés à la direction
            $res['results'] = array_map(fn ($p) => ['fiche' => null] + $p, $res['results']);
        }

        return $this->json($res);
    }

    /** Création d'un panneau (catalogue partagé avec le site public) rattaché à un réseau. */
    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/panneaux', methods: ['POST'])]
    public function creer(Request $r, EnregistrerPanneau $enregistrer): JsonResponse
    {
        $id = $this->enregistrer($r, null, $enregistrer);

        return $this->json(['id' => $id], 201);
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/panneaux/{id<\d+>}', methods: ['PUT'])]
    public function modifier(int $id, Request $r, EnregistrerPanneau $enregistrer): JsonResponse
    {
        return $this->json(['id' => $this->enregistrer($r, $id, $enregistrer)]);
    }

    /** Archive le panneau : il disparaît du parc actif mais reste dans l'historique des contrats. */
    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/panneaux/{id<\d+>}', methods: ['DELETE'])]
    public function archiver(int $id, EnregistrerPanneau $enregistrer): JsonResponse
    {
        $enregistrer->archiver($id);

        return $this->json(null, 204);
    }

    private function enregistrer(Request $r, ?int $id, EnregistrerPanneau $enregistrer): int
    {
        $p = $this->payload($r);

        return $enregistrer($id, (string) $p->texte('reseau', true), [
            'reference' => (string) $p->texte('reference', true), 'commune' => $p->texte('commune'), 'localisation' => $p->texte('localisation'),
            'tailleId' => $p->entier('tailleId'), 'illuminationId' => $p->entier('illuminationId'), 'surfaceM2' => $p->decimal('surfaceM2'),
            'tarifMensuelHt' => $p->entier('tarifMensuelHt', false, 0), 'gpsLat' => $p->texte('gpsLat'), 'gpsLong' => $p->texte('gpsLong'),
            'faces' => array_key_exists('faces', $p->brut()) ? $this->faces($p) : null,
        ], [
            'loyerLandlord' => (int) $p->entier('loyerLandlordMensuel', false, 0), 'taxeOdp' => (int) $p->entier('taxeOdpMensuelle', false, 0), 'tmParM2' => (float) $p->decimal('taxeMunicipaleParM2', false, 0.0),
            'electricite' => (int) $p->entier('electriciteMensuelle', false, 0), 'taxeFonciere' => (int) $p->entier('taxeFonciereMensuelle', false, 0),
        ]);
    }

    /** @return list<array{id:?int, numFace:string, prix:int, etat:string, legende:?string}> */
    private function faces(\App\Gestion\UI\Http\Payload $p): array
    {
        $out = [];
        foreach ($p->liste('faces') as $i => $f) {
            $f = new \App\Gestion\UI\Http\Payload(is_array($f) ? $f : []);
            $etat = $f->texte('etat') ?? 'Libre';
            if (!in_array($etat, ['Libre', 'Reserve', 'Encours'], true)) {
                throw new DomainException(sprintf('État inconnu pour la face %d.', $i + 1), 'validation');
            }
            $out[] = ['id' => $f->entier('id'), 'numFace' => $f->texte('numFace') ?? (string) ($i + 1), 'prix' => (int) $f->entier('prix', false, 0), 'etat' => $etat, 'legende' => $f->texte('legende')];
        }

        return $out;
    }

    /** Photos qui identifient le panneau : photo principale puis images de ses faces. */
    #[Route('/panneaux/{id<\d+>}/photos', methods: ['GET'])]
    public function photos(int $id): JsonResponse
    {
        return $this->json($this->q->photos($id));
    }

    #[IsGranted('ROLE_OPERATION')]
    #[Route('/panneaux/{id<\d+>}/photo', methods: ['POST'])]
    public function definirPhoto(int $id, Request $r, DefinirPhotoPanneau $definir): JsonResponse
    {
        $f = $this->televerse($r, 'fichier');

        return $this->json(['photo' => $definir($id, $f->getPathname(), $f->getClientOriginalName())], 201);
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/panneaux/{id<\d+>}/fiche', methods: ['PUT'])]
    public function definir(int $id, Request $r, DefinirFichePanneau $definir): JsonResponse
    {
        $p = $this->payload($r);
        $reseau = (string) $p->texte('reseau', true);
        $f = $definir($id, $reseau, $p->entier('loyerLandlordMensuel', false, 0), $p->entier('taxeOdpMensuelle', false, 0), $p->decimal('taxeMunicipaleParM2', false, 0.0), $p->decimal('surfaceM2'),
            $p->entier('electriciteMensuelle', false, 0), $p->entier('taxeFonciereMensuelle', false, 0), $p->entier('tarifMensuelHt', false, 0));

        return $this->json(['panneauId' => $f->panneauId(), 'reseau' => $f->reseau(), 'coutsMensuels' => $f->coutsMensuels()]);
    }

    #[IsGranted('ROLE_DIRECTION')]
    #[Route('/imports/panneaux', methods: ['POST'])]
    public function importer(Request $r, ImporterFichesPanneaux $import, LecteurTableur $lecteur): JsonResponse
    {
        $f = $this->televerse($r, 'fichier');

        return $this->json($import($lecteur->lire($f->getPathname(), $f->getClientOriginalName())));
    }
}
