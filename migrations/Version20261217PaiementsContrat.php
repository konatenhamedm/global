<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Historique des encaissements d'un contrat (date, mode, référence) ; les montants déjà encaissés sont repris en un paiement « reprise ». */
final class Version20261217PaiementsContrat extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Gestion : table gestion_paiement_contrat et reprise des encaissements existants';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE gestion_paiement_contrat (id SERIAL NOT NULL, contrat_id INT NOT NULL, montant INT NOT NULL, date_paiement DATE NOT NULL, mode VARCHAR(20) NOT NULL, reference VARCHAR(120) DEFAULT NULL, note TEXT DEFAULT NULL, enregistre_par VARCHAR(255) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_GESTION_PAIEMENT_CONTRAT ON gestion_paiement_contrat (contrat_id)');
        $this->addSql('CREATE INDEX idx_gestion_paiement_date ON gestion_paiement_contrat (date_paiement)');
        $this->addSql('ALTER TABLE gestion_paiement_contrat ADD CONSTRAINT fk_gestion_paiement_contrat FOREIGN KEY (contrat_id) REFERENCES gestion_contrat_location (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        // Reprise : un contrat qui a déjà un montant encaissé reçoit un paiement unique pour que l'historique soit cohérent avec le cumul.
        $this->addSql("INSERT INTO gestion_paiement_contrat (contrat_id, montant, date_paiement, mode, reference, note, enregistre_par, created_at) SELECT id, montant_paye, CAST(created_at AS DATE), 'AUTRE', NULL, 'Reprise des encaissements antérieurs', NULL, NOW() FROM gestion_contrat_location WHERE montant_paye > 0");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE gestion_paiement_contrat');
    }
}
