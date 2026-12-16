<?php

namespace App\Gestion\Application\Port;

use App\Gestion\Domain\Model\ContratLocation;
use App\Gestion\Domain\Model\RapportPose;

/** Production des états : chaque méthode renvoie le chemin d'un fichier temporaire généré. */
interface GenerateurDocuments
{
    /** @param array<string,mixed> $client coordonnées du client @param array<string,mixed> $societe profil société (GererSociete::profil) */
    public function contratWord(ContratLocation $contrat, array $client, array $societe, bool $signer): string;

    /** @param array<string,mixed> $client @param array<string,mixed> $societe */
    public function contratPdf(ContratLocation $contrat, array $client, array $societe, bool $signer): string;

    /** @param array<string,mixed> $client @param array<string,mixed> $societe */
    public function contratExcel(ContratLocation $contrat, array $client, array $societe, bool $signer): string;

    public function rapportPosePpt(RapportPose $rapport): string;

    /** @param list<array<string,mixed>> $panneaux lignes issues de ConsultationParc::panneauxDisponibles */
    public function panneauxDisponiblesPpt(string $titre, array $panneaux): string;

    /** @param array<string,mixed> $proforma résultat de CalculerProforma @param array<string,mixed> $societe profil de la société (GererSociete::profil) */
    public function proformaExcel(array $proforma, array $societe, bool $signer): string;

    /** @param array<string,mixed> $proforma @param array<string,mixed> $societe */
    public function proformaPdf(array $proforma, array $societe, bool $signer): string;

    /** @param list<string> $entetes @param list<list<scalar|null>> $lignes */
    public function tableauExcel(string $titre, array $entetes, array $lignes): string;
}
