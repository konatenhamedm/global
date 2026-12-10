<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SqlitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour la refonte du site public GLOBAL OUTDOOR :
 * - Nouvelles tables : demande_devis, demande_devis_ligne, demande_devis_historique, message_contact, password_reset_token
 * - Nouveaux champs sur panneau, face, client, personne et user
 */
final class Version20261210SitePublicGlobalOutdoor extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Endpoints et champs du nouveau site public GLOBAL OUTDOOR (devis sans compte, contact, panneaux enrichis, inscription atomique, mot de passe oublié)';
    }

    public function up(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();
        $isPg = $platform instanceof PostgreSQLPlatform;
        $isSqlite = $platform instanceof SqlitePlatform;
        $sm = $this->connection->createSchemaManager();

        $userTable = $isPg ? '"user"' : ($isSqlite ? 'user' : '`user`');
        $pkDef = $isPg
            ? 'SERIAL PRIMARY KEY'
            : ($isSqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL' : 'INT AUTO_INCREMENT NOT NULL PRIMARY KEY');
        $dtType = $isPg ? 'TIMESTAMP(0) WITHOUT TIME ZONE' : 'DATETIME';
        $textType = $isPg ? 'TEXT' : ($isSqlite ? 'CLOB' : 'LONGTEXT');
        $boolTrue = ($isPg) ? 'BOOLEAN DEFAULT TRUE NOT NULL' : 'TINYINT(1) DEFAULT 1 NOT NULL';
        $boolFalse = ($isPg) ? 'BOOLEAN DEFAULT FALSE NOT NULL' : 'TINYINT(1) DEFAULT 0 NOT NULL';
        $boolNull = ($isPg) ? 'BOOLEAN DEFAULT NULL' : 'TINYINT(1) DEFAULT NULL';

        // 1. Nouvelles colonnes sur panneau
        if ($sm->tablesExist(['panneau'])) {
            $cols = array_change_key_case($sm->listTableColumns('panneau'), CASE_LOWER);

            if (!isset($cols['slug'])) {
                $this->addSql('ALTER TABLE panneau ADD COLUMN slug VARCHAR(255) DEFAULT NULL');
                $this->addSql('CREATE UNIQUE INDEX UNIQ_PANNEAU_SLUG ON panneau (slug)');
            }
            if (!isset($cols['gps_confirme'])) {
                $this->addSql("ALTER TABLE panneau ADD COLUMN gps_confirme {$boolTrue}");
            }
            if (!isset($cols['commune'])) {
                $this->addSql('ALTER TABLE panneau ADD COLUMN commune VARCHAR(255) DEFAULT NULL');
            }
            if (!isset($cols['gamme'])) {
                $this->addSql('ALTER TABLE panneau ADD COLUMN gamme VARCHAR(150) DEFAULT NULL');
            }
            if (!isset($cols['trafic'])) {
                $this->addSql('ALTER TABLE panneau ADD COLUMN trafic INT DEFAULT NULL');
            }
            if (!isset($cols['disponible'])) {
                $this->addSql("ALTER TABLE panneau ADD COLUMN disponible {$boolNull}");
            }
            if (!isset($cols['vedette'])) {
                $this->addSql("ALTER TABLE panneau ADD COLUMN vedette {$boolFalse}");
            }
            if (!isset($cols['actif'])) {
                $this->addSql("ALTER TABLE panneau ADD COLUMN actif {$boolTrue}");
            }
            if (!isset($cols['tarif_mensuel'])) {
                $this->addSql('ALTER TABLE panneau ADD COLUMN tarif_mensuel DOUBLE PRECISION DEFAULT NULL');
            }
            if (!isset($cols['surface'])) {
                $this->addSql('ALTER TABLE panneau ADD COLUMN surface DOUBLE PRECISION DEFAULT NULL');
            }
            if (!isset($cols['vignette_id'])) {
                $this->addSql('ALTER TABLE panneau ADD COLUMN vignette_id INT DEFAULT NULL');
                if (!$isSqlite) {
                    $this->addSql('ALTER TABLE panneau ADD CONSTRAINT FK_PANNEAU_VIGNETTE FOREIGN KEY (vignette_id) REFERENCES param_fichier (id) ON DELETE SET NULL');
                }
                $this->addSql('CREATE INDEX IDX_PANNEAU_VIGNETTE ON panneau (vignette_id)');
            }

            if (isset($cols['gps_long']) && $cols['gps_long']->getNotnull()) {
                if ($isPg) {
                    $this->addSql('ALTER TABLE panneau ALTER COLUMN gps_long DROP NOT NULL');
                } elseif (!$isSqlite) {
                    $this->addSql('ALTER TABLE panneau MODIFY gps_long VARCHAR(255) DEFAULT NULL');
                }
            }
            if (isset($cols['gps_lat']) && $cols['gps_lat']->getNotnull()) {
                if ($isPg) {
                    $this->addSql('ALTER TABLE panneau ALTER COLUMN gps_lat DROP NOT NULL');
                } elseif (!$isSqlite) {
                    $this->addSql('ALTER TABLE panneau MODIFY gps_lat VARCHAR(255) DEFAULT NULL');
                }
            }
        }

        // 2. Nouvelle colonne legende sur face
        if ($sm->tablesExist(['face'])) {
            $cols = array_change_key_case($sm->listTableColumns('face'), CASE_LOWER);
            if (!isset($cols['legende'])) {
                $this->addSql("ALTER TABLE face ADD COLUMN legende {$textType} DEFAULT NULL");
            }
        }

        // 3. Nouvelles colonnes sur client & personne & user
        if ($sm->tablesExist(['personne'])) {
            $pCols = array_change_key_case($sm->listTableColumns('personne'), CASE_LOWER);
            if (isset($pCols['contact']) && $pCols['contact']->getNotnull()) {
                if ($isPg) {
                    $this->addSql('ALTER TABLE personne ALTER COLUMN contact DROP NOT NULL');
                } elseif (!$isSqlite) {
                    $this->addSql('ALTER TABLE personne MODIFY contact VARCHAR(255) DEFAULT NULL');
                }
            }
        }

        if ($sm->tablesExist(['client'])) {
            $cols = array_change_key_case($sm->listTableColumns('client'), CASE_LOWER);
            if (!isset($cols['entreprise'])) {
                $this->addSql('ALTER TABLE client ADD COLUMN entreprise VARCHAR(255) DEFAULT NULL');
            }
            if (!isset($cols['consentement_at'])) {
                $this->addSql("ALTER TABLE client ADD COLUMN consentement_at {$dtType} DEFAULT NULL");
            }
        }

        if ($sm->tablesExist(['user'])) {
            $cols = array_change_key_case($sm->listTableColumns('user'), CASE_LOWER);
            if (!isset($cols['consentement_at'])) {
                $this->addSql("ALTER TABLE {$userTable} ADD COLUMN consentement_at {$dtType} DEFAULT NULL");
            }
        }

        // 4. Table demande_devis
        if (!$sm->tablesExist(['demande_devis'])) {
            $this->addSql("CREATE TABLE demande_devis (
                id {$pkDef},
                client_id INT DEFAULT NULL,
                traite_par_id INT DEFAULT NULL,
                commande_id INT DEFAULT NULL,
                numero VARCHAR(50) NOT NULL,
                prenom VARCHAR(100) NOT NULL,
                nom VARCHAR(100) NOT NULL,
                entreprise VARCHAR(150) DEFAULT NULL,
                email VARCHAR(180) NOT NULL,
                telephone VARCHAR(30) NOT NULL,
                date_debut_souhaitee DATE DEFAULT NULL,
                duree_mois INT DEFAULT NULL,
                duree_libelle VARCHAR(100) DEFAULT NULL,
                message {$textType} DEFAULT NULL,
                consentement_at {$dtType} NOT NULL,
                etat VARCHAR(30) DEFAULT 'RECUE' NOT NULL,
                source VARCHAR(50) DEFAULT 'site' NOT NULL,
                ip VARCHAR(64) DEFAULT NULL,
                created_at {$dtType} NOT NULL,
                updated_at {$dtType} NOT NULL,
                CONSTRAINT FK_DEMANDE_DEVIS_CLIENT FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE SET NULL,
                CONSTRAINT FK_DEMANDE_DEVIS_TRAITE_PAR FOREIGN KEY (traite_par_id) REFERENCES {$userTable} (id) ON DELETE SET NULL,
                CONSTRAINT FK_DEMANDE_DEVIS_COMMANDE FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE SET NULL
            )");
            $this->addSql('CREATE UNIQUE INDEX UNIQ_DEMANDE_DEVIS_NUMERO ON demande_devis (numero)');
            $this->addSql('CREATE INDEX IDX_DEMANDE_DEVIS_CLIENT ON demande_devis (client_id)');
            $this->addSql('CREATE INDEX IDX_DEMANDE_DEVIS_EMAIL ON demande_devis (email)');
            $this->addSql('CREATE INDEX IDX_DEMANDE_DEVIS_ETAT ON demande_devis (etat)');
            $this->addSql('CREATE INDEX IDX_DEMANDE_DEVIS_IP_CREATED ON demande_devis (ip, created_at)');
        }

        // 5. Table demande_devis_ligne
        if (!$sm->tablesExist(['demande_devis_ligne'])) {
            $this->addSql("CREATE TABLE demande_devis_ligne (
                id {$pkDef},
                demande_id INT NOT NULL,
                panneau_id INT NOT NULL,
                face_id INT DEFAULT NULL,
                CONSTRAINT FK_DDL_DEMANDE FOREIGN KEY (demande_id) REFERENCES demande_devis (id) ON DELETE CASCADE,
                CONSTRAINT FK_DDL_PANNEAU FOREIGN KEY (panneau_id) REFERENCES panneau (id) ON DELETE CASCADE,
                CONSTRAINT FK_DDL_FACE FOREIGN KEY (face_id) REFERENCES face (id) ON DELETE SET NULL
            )");
            $this->addSql('CREATE INDEX IDX_DDL_DEMANDE ON demande_devis_ligne (demande_id)');
            $this->addSql('CREATE INDEX IDX_DDL_PANNEAU ON demande_devis_ligne (panneau_id)');
            $this->addSql('CREATE INDEX IDX_DDL_FACE ON demande_devis_ligne (face_id)');
        }

        // 6. Table demande_devis_historique
        if (!$sm->tablesExist(['demande_devis_historique'])) {
            $this->addSql("CREATE TABLE demande_devis_historique (
                id {$pkDef},
                demande_id INT NOT NULL,
                user_id INT DEFAULT NULL,
                ancien_etat VARCHAR(30) DEFAULT NULL,
                nouvel_etat VARCHAR(30) NOT NULL,
                commentaire {$textType} DEFAULT NULL,
                created_at {$dtType} NOT NULL,
                CONSTRAINT FK_DDH_DEMANDE FOREIGN KEY (demande_id) REFERENCES demande_devis (id) ON DELETE CASCADE,
                CONSTRAINT FK_DDH_USER FOREIGN KEY (user_id) REFERENCES {$userTable} (id) ON DELETE SET NULL
            )");
            $this->addSql('CREATE INDEX IDX_DDH_DEMANDE ON demande_devis_historique (demande_id)');
            $this->addSql('CREATE INDEX IDX_DDH_USER ON demande_devis_historique (user_id)');
        }

        // 7. Table message_contact
        if (!$sm->tablesExist(['message_contact'])) {
            $this->addSql("CREATE TABLE message_contact (
                id {$pkDef},
                client_id INT DEFAULT NULL,
                prenom VARCHAR(100) NOT NULL,
                nom VARCHAR(100) NOT NULL,
                email VARCHAR(180) NOT NULL,
                telephone VARCHAR(30) DEFAULT NULL,
                objet VARCHAR(30) NOT NULL,
                objet_libelle VARCHAR(150) NOT NULL,
                message {$textType} NOT NULL,
                consentement_at {$dtType} NOT NULL,
                ip VARCHAR(64) DEFAULT NULL,
                created_at {$dtType} NOT NULL,
                CONSTRAINT FK_MESSAGE_CONTACT_CLIENT FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE SET NULL
            )");
            $this->addSql('CREATE INDEX IDX_MESSAGE_CONTACT_CLIENT ON message_contact (client_id)');
            $this->addSql('CREATE INDEX IDX_MESSAGE_CONTACT_IP_CREATED ON message_contact (ip, created_at)');
        }

        // 8. Table password_reset_token
        if (!$sm->tablesExist(['password_reset_token'])) {
            $this->addSql("CREATE TABLE password_reset_token (
                id {$pkDef},
                user_id INT NOT NULL,
                token_hash VARCHAR(64) NOT NULL,
                expires_at {$dtType} NOT NULL,
                used_at {$dtType} DEFAULT NULL,
                ip VARCHAR(64) DEFAULT NULL,
                created_at {$dtType} NOT NULL,
                CONSTRAINT FK_PRT_USER FOREIGN KEY (user_id) REFERENCES {$userTable} (id) ON DELETE CASCADE
            )");
            $this->addSql('CREATE UNIQUE INDEX UNIQ_PRT_TOKEN_HASH ON password_reset_token (token_hash)');
            $this->addSql('CREATE INDEX IDX_PRT_USER ON password_reset_token (user_id)');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS password_reset_token');
        $this->addSql('DROP TABLE IF EXISTS message_contact');
        $this->addSql('DROP TABLE IF EXISTS demande_devis_historique');
        $this->addSql('DROP TABLE IF EXISTS demande_devis_ligne');
        $this->addSql('DROP TABLE IF EXISTS demande_devis');
    }
}
