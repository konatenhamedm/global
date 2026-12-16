<?php

namespace App\Gestion\Infrastructure\Storage;

use App\Gestion\Application\Port\FileStorage;
use App\Gestion\Domain\Exception\DomainException;

final class LocalFileStorage implements FileStorage
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    public function __construct(private readonly string $racine)
    {
    }

    public function stocker(string $dossier, string $cheminTemporaire, string $nomOriginal): string
    {
        $ext = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));
        if (!in_array($ext, self::EXTENSIONS, true)) {
            throw new DomainException('Format de fichier non accepté (JPG, PNG, WEBP ou PDF).', 'fichier_invalide');
        }
        $dossier = trim(preg_replace('#[^A-Za-z0-9/_-]#', '', $dossier) ?? '', '/');
        $cible = $this->racine.'/'.$dossier;
        if (!is_dir($cible) && !mkdir($cible, 0775, true) && !is_dir($cible)) {
            throw new DomainException('Impossible de créer le dossier de stockage.', 'stockage');
        }
        $nom = bin2hex(random_bytes(8)).'.'.$ext;
        if (!@copy($cheminTemporaire, $cible.'/'.$nom)) {
            throw new DomainException('Échec de l\'enregistrement du fichier.', 'stockage');
        }

        return $dossier.'/'.$nom;
    }

    public function cheminAbsolu(string $cheminRelatif): string
    {
        $chemin = realpath($this->racine.'/'.$cheminRelatif);
        $racine = realpath($this->racine);
        if (!$chemin || !$racine || !str_starts_with($chemin, $racine.DIRECTORY_SEPARATOR)) {
            throw new DomainException('Fichier introuvable.', 'not_found');
        }

        return $chemin;
    }
}
