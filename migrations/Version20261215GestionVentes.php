<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

/**
 * Backoffice « Gestion des ventes » (cahier des charges du 18/03/2025) :
 * fiches panneau (réseau + coûts), contrats de location, commandes d'impression & poses,
 * rapports de pose, propositions commerciales et relances.
 * Écrite avec l'API Schema de DBAL : identique sur MySQL, PostgreSQL et SQLite.
 */
final class Version20261215GestionVentes extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Gestion des ventes : fiches panneau, contrats, impressions/poses, rapports de pose, propositions, relances';
    }

    public function up(Schema $schema): void
    {
        // Rejouable sans risque : le déploiement exécute cette migration à chaque livraison.
        if ($schema->hasTable('gestion_proforma')) {
            return;
        }

        $id = fn (Table $t) => $t->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $int = fn (Table $t, string $n, bool $null = false, mixed $def = null) => $t->addColumn($n, Types::INTEGER, ['notnull' => !$null]);
        $str = fn (Table $t, string $n, int $len, bool $null = false) => $t->addColumn($n, Types::STRING, ['length' => $len, 'notnull' => !$null]);
        $txt = fn (Table $t, string $n, bool $null = true) => $t->addColumn($n, Types::TEXT, ['notnull' => !$null]);
        $flt = fn (Table $t, string $n, bool $null = false, mixed $def = null) => $t->addColumn($n, Types::FLOAT, ['notnull' => !$null]);
        $dt = fn (Table $t, string $n, bool $null = false) => $t->addColumn($n, Types::DATETIME_IMMUTABLE, ['notnull' => !$null]);
        $date = fn (Table $t, string $n, bool $null = false) => $t->addColumn($n, Types::DATE_IMMUTABLE, ['notnull' => !$null]);

        // Paramétrage : pays, villes, réseaux
        $t = $schema->createTable('gestion_pays');
        $id($t); $str($t, 'code', 2); $str($t, 'nom', 120);
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['code'], 'uniq_gestion_pays_code');

        $t = $schema->createTable('gestion_ville');
        $id($t); $int($t, 'pays_id'); $str($t, 'nom', 120);
        $t->setPrimaryKey(['id']);
        $t->addIndex(['pays_id'], 'idx_gestion_ville_pays');

        $t = $schema->createTable('gestion_reseau');
        $id($t); $str($t, 'code', 40); $str($t, 'libelle', 150); $txt($t, 'description'); $int($t, 'pays_id', true); $int($t, 'ordre'); $t->addColumn('actif', Types::BOOLEAN, []);
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['code'], 'uniq_gestion_reseau_code');

        $t = $schema->createTable('gestion_proforma');
        $id($t); $str($t, 'numero', 30); $str($t, 'type', 30); $int($t, 'client_id', true); $str($t, 'client_nom', 255); $t->addColumn('donnees', Types::JSON); $int($t, 'total_ttc'); $str($t, 'auteur_nom', 255, true); $dt($t, 'cree_le'); $dt($t, 'modifie_le');
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['numero'], 'uniq_gestion_proforma_numero');

        $t = $schema->createTable('gestion_parametre');
        $str($t, 'cle', 60); $txt($t, 'valeur');
        $t->setPrimaryKey(['cle']);

        // Fiche panneau
        $t = $schema->createTable('gestion_fiche_panneau');
        $id($t); $int($t, 'panneau_id'); $str($t, 'reference', 120); $str($t, 'reseau', 40);
        $int($t, 'loyer_landlord_mensuel', false, 0); $int($t, 'taxe_odp_mensuelle', false, 0); $flt($t, 'taxe_municipale_par_m2', false, 0); $flt($t, 'surface_m2', false, 0);
        $int($t, 'electricite_mensuelle', false, 0); $int($t, 'taxe_fonciere_mensuelle', false, 0); $int($t, 'tarif_mensuel_ht', false, 0); $dt($t, 'updated_at');
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['panneau_id'], 'uniq_gestion_fiche_panneau');

        // Contrat de location
        $t = $schema->createTable('gestion_contrat_location');
        $id($t); $str($t, 'numero', 40); $int($t, 'client_id'); $str($t, 'client_nom', 255); $str($t, 'client_contact', 255, true); $str($t, 'marque', 255, true);
        $str($t, 'commercial_nom', 255, true); $str($t, 'termes_paiement', 255, true); $txt($t, 'conditions_vente'); $flt($t, 'remise_pct', false, 0);
        $str($t, 'statut', 20); $str($t, 'statut_paiement', 20); $int($t, 'montant_paye', false, 0); $dt($t, 'created_at'); $dt($t, 'envoye_le', true); $dt($t, 'signe_le', true);
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['numero'], 'uniq_gestion_contrat_numero');
        $t->addIndex(['client_id'], 'idx_gestion_contrat_client');

        $t = $schema->createTable('gestion_contrat_ligne');
        $id($t); $int($t, 'contrat_id'); $int($t, 'panneau_id'); $str($t, 'reference', 120); $txt($t, 'emplacement'); $str($t, 'format', 120, true); $str($t, 'eclairage', 120, true);
        $date($t, 'date_debut'); $date($t, 'date_fin'); $int($t, 'loyer_mensuel_ht'); $int($t, 'taxe_odp_mensuelle', false, 0); $int($t, 'taxe_tm_mensuelle', false, 0);
        $t->addColumn('taxes_en_sus', Types::BOOLEAN, []);
        $t->setPrimaryKey(['id']);
        $t->addIndex(['panneau_id', 'date_debut', 'date_fin'], 'idx_gestion_ligne_panneau');
        $t->addForeignKeyConstraint('gestion_contrat_location', ['contrat_id'], ['id'], ['onDelete' => 'CASCADE'], 'fk_gestion_ligne_contrat');

        // Rapport de pose (avant les commandes qui le référencent)
        $t = $schema->createTable('gestion_rapport_pose');
        $id($t); $str($t, 'numero', 40); $int($t, 'client_id'); $str($t, 'client_nom', 255); $dt($t, 'created_at'); $dt($t, 'envoye_le', true); $str($t, 'envoye_a', 255, true);
        $dt($t, 'valide_le', true); $txt($t, 'validation_note'); $str($t, 'validation_preuve', 500, true);
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['numero'], 'uniq_gestion_rapport_numero');

        // Commande d'impression
        $t = $schema->createTable('gestion_commande_impression');
        $id($t); $str($t, 'numero', 40); $int($t, 'client_id'); $str($t, 'client_nom', 255); $str($t, 'client_contact', 255, true); $int($t, 'panneau_id'); $str($t, 'panneau_reference', 120);
        $int($t, 'montant_impression_ht'); $int($t, 'montant_pose_ht', false, 0); $int($t, 'cout_production_ht', false, 0); $str($t, 'format', 120, true);
        $flt($t, 'largeur_m', true); $flt($t, 'hauteur_m', true); $txt($t, 'caracteristiques_bache'); $txt($t, 'conditions_vente'); $int($t, 'contrat_id', true);
        $str($t, 'statut_pose', 20); $str($t, 'statut_paiement', 20); $int($t, 'montant_paye', false, 0);
        $date($t, 'date_pose_prevue', true); $date($t, 'date_retrait_prevue', true); $date($t, 'date_pose_reelle', true); $date($t, 'date_retrait_reel', true);
        $dt($t, 'created_at'); $int($t, 'rapport_id', true);
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['numero'], 'uniq_gestion_impression_numero');
        $t->addIndex(['client_id'], 'idx_gestion_impression_client');
        $t->addForeignKeyConstraint('gestion_rapport_pose', ['rapport_id'], ['id'], ['onDelete' => 'SET NULL'], 'fk_gestion_impression_rapport');

        $t = $schema->createTable('gestion_photo_pose');
        $id($t); $int($t, 'commande_id'); $str($t, 'type_photo', 12); $str($t, 'chemin', 500); $str($t, 'nom_original', 255, true); $dt($t, 'created_at');
        $t->setPrimaryKey(['id']);
        $t->addForeignKeyConstraint('gestion_commande_impression', ['commande_id'], ['id'], ['onDelete' => 'CASCADE'], 'fk_gestion_photo_commande');

        // Propositions commerciales & relances
        $t = $schema->createTable('gestion_proposition');
        $id($t); $str($t, 'reference', 40); $int($t, 'client_id'); $str($t, 'client_nom', 255); $str($t, 'objet', 500); $int($t, 'montant_estime_ht'); $int($t, 'probabilite');
        $date($t, 'envoye_le'); $str($t, 'commercial_nom', 255, true); $txt($t, 'commentaire'); $str($t, 'statut', 20); $dt($t, 'created_at'); $dt($t, 'decise_le', true);
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['reference'], 'uniq_gestion_proposition_ref');

        $t = $schema->createTable('gestion_relance');
        $id($t); $str($t, 'cible', 20); $int($t, 'cible_id'); $str($t, 'canal', 20); $txt($t, 'note'); $str($t, 'auteur_nom', 255, true); $dt($t, 'date_relance');
        $t->setPrimaryKey(['id']);
        $t->addIndex(['cible', 'cible_id'], 'idx_gestion_relance_cible');
    }

    /** Données de départ : Côte d'Ivoire et les trois réseaux historiques (l'administrateur en crée d'autres depuis le backoffice). */
    public function postUp(Schema $schema): void
    {
        if ((int) $this->connection->fetchOne('SELECT COUNT(*) FROM gestion_pays') > 0) {
            return;
        }

        $this->connection->insert('gestion_pays', ['code' => 'CI', 'nom' => "Côte d'Ivoire"]);
        $pays = (int) $this->connection->fetchOne("SELECT id FROM gestion_pays WHERE code = 'CI'");
        foreach ([['GRAND_FORMAT', 'Grands formats (Abidjan)', 1], ['4X3', '4x3 (intérieur du pays)', 2], ['AEROPORT', 'Aéroports (Bouaké, Korhogo, San Pedro)', 3]] as [$code, $libelle, $ordre]) {
            $this->connection->insert('gestion_reseau', ['code' => $code, 'libelle' => $libelle, 'description' => null, 'pays_id' => $pays, 'ordre' => $ordre, 'actif' => true], ['actif' => Types::BOOLEAN]);
        }
    }

    public function down(Schema $schema): void
    {
        foreach (['gestion_proforma', 'gestion_parametre', 'gestion_reseau', 'gestion_ville', 'gestion_pays', 'gestion_relance', 'gestion_proposition', 'gestion_photo_pose', 'gestion_commande_impression', 'gestion_rapport_pose', 'gestion_contrat_ligne', 'gestion_contrat_location', 'gestion_fiche_panneau'] as $t) {
            $schema->dropTable($t);
        }
    }
}
