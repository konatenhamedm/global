<?php

namespace App\Gestion\Application\Panneau;

use App\Gestion\Application\Port\PanneauCatalogue;
use App\Gestion\Application\Port\PhotoPanneau;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Exception\NotFoundException;

/** Enregistre la photo qui identifie un panneau (image JPEG, PNG ou WebP). */
final class DefinirPhotoPanneau
{
    private const EXTENSIONS = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp'];

    public function __construct(private readonly PanneauCatalogue $panneaux, private readonly PhotoPanneau $photos)
    {
    }

    /** @return string chemin relatif à uploads/ */
    public function __invoke(int $panneauId, string $cheminTemporaire, string $nomOriginal): string
    {
        $this->panneaux->trouver($panneauId) ?? throw NotFoundException::of('Panneau', $panneauId);
        $extension = self::EXTENSIONS[strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION))] ?? null;
        if ($extension === null || !@getimagesize($cheminTemporaire)) {
            throw new DomainException('La photo doit être une image JPEG, PNG ou WebP.', 'photo_invalide');
        }

        return $this->photos->definir($panneauId, $cheminTemporaire, $extension);
    }
}
