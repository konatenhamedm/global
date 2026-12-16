<?php

namespace App\Gestion\Application\Port;

interface FileStorage
{
    /** Enregistre le fichier et renvoie son chemin relatif (ex. gestion/poses/abc.jpg). */
    public function stocker(string $dossier, string $cheminTemporaire, string $nomOriginal): string;

    public function cheminAbsolu(string $cheminRelatif): string;
}
