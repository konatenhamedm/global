<?php

namespace App\Gestion\Application\Societe;

use App\Gestion\Application\Port\FileStorage;
use App\Gestion\Domain\Exception\DomainException;
use App\Gestion\Domain\Repository\ParametreRepository;

/**
 * Identité de la société et signataire, reproduits sur les proformas, contrats et rapports.
 * La signature (image) est celle de l'administrateur ; à défaut, la signature fournie avec les modèles d'origine.
 */
final class GererSociete
{
    public const DEFAUTS = [
        'raisonSociale' => 'GLOBAL OUTDOOR SYSTEMS COTE D\'IVOIRE SA',
        'enseigne' => 'OUTDOOR SYSTEMS CÔTE D\'IVOIRE',
        'adresse1' => 'Résidence Boulä, appt C3, 3ème étage',
        'adresse2' => 'Riviera Palmeraie, Cocody, Abidjan - Côte d\'Ivoire',
        'telephone' => '(+225) 27 22 39 58 46',
        'rccm' => 'RCCM 256760 – CC 0040848X',
        'signataireNom' => 'Claire MALTHET',
        'signataireFonction' => 'Directrice Générale',
        'signataireSociete' => 'Global Outdoor Systems CI',
        'reglement' => 'Par chèque ou virement bancaire',
        'interetsRetard' => '2% par mois de retard',
        'conditionsReglement' => '50% à la commande, solde à la pose',
    ];
    private const SIGNATURE = 'signatureChemin';

    public function __construct(private readonly ParametreRepository $params, private readonly FileStorage $storage)
    {
    }

    /** @return array<string,mixed> profil complet (valeurs par défaut incluses) + chemin absolu de la signature à utiliser */
    public function profil(): array
    {
        $p = array_filter($this->params->tous(), static fn ($v) => $v !== null && $v !== '') + self::DEFAUTS;
        $perso = $p[self::SIGNATURE] ?? null;
        $p['signaturePersonnalisee'] = $perso !== null;
        $p['signatureAbsolue'] = __DIR__.'/../../Infrastructure/Document/assets/signature-defaut.png';
        if ($perso !== null) {
            try {
                $p['signatureAbsolue'] = $this->storage->cheminAbsolu($perso);
            } catch (DomainException) {
                $p['signaturePersonnalisee'] = false;
            }
        }
        unset($p[self::SIGNATURE]);

        return $p;
    }

    /** @param array<string,mixed> $in */
    public function enregistrer(array $in): array
    {
        if (trim((string) ($in['raisonSociale'] ?? self::DEFAUTS['raisonSociale'])) === '') {
            throw new DomainException('La raison sociale est obligatoire.', 'validation');
        }
        foreach (array_keys(self::DEFAUTS) as $cle) {
            if (array_key_exists($cle, $in)) {
                $this->params->definir($cle, mb_substr(trim((string) $in[$cle]), 0, 500));
            }
        }

        return $this->profil();
    }

    public function definirSignature(string $cheminTemporaire, string $nomOriginal): array
    {
        $info = @getimagesize($cheminTemporaire);
        if ($info === false || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            throw new DomainException('La signature doit être une image PNG ou JPEG (idéalement fond transparent).', 'validation');
        }
        $this->params->definir(self::SIGNATURE, $this->storage->stocker('signatures', $cheminTemporaire, $nomOriginal));

        return $this->profil();
    }

    public function retirerSignature(): array
    {
        $this->params->definir(self::SIGNATURE, null);

        return $this->profil();
    }
}
