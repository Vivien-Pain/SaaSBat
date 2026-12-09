<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202083230 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE quote (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(64) NOT NULL, status VARCHAR(20) NOT NULL, total_ht NUMERIC(12, 2) NOT NULL, total_ttc NUMERIC(12, 2) NOT NULL, created_at DATETIME NOT NULL, project_id INT NOT NULL, UNIQUE INDEX UNIQ_QUOTE_REFERENCE (reference), INDEX IDX_6B71CBF4166D1F9C (project_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE quote_line (id INT AUTO_INCREMENT NOT NULL, client_label VARCHAR(255) NOT NULL, quantity NUMERIC(12, 4) NOT NULL, unit_price NUMERIC(12, 4) NOT NULL, total_price NUMERIC(12, 2) NOT NULL, vat_rate NUMERIC(5, 2) NOT NULL, vat_amount NUMERIC(12, 2) NOT NULL, materials_snapshot JSON NOT NULL, labor_hours NUMERIC(12, 4) NOT NULL, labor_cost NUMERIC(12, 2) NOT NULL, quote_id INT NOT NULL, kit_id INT NOT NULL, measurement_id INT NOT NULL, INDEX IDX_43F3EB7CDB805178 (quote_id), INDEX IDX_43F3EB7C3A8E60EF (kit_id), INDEX IDX_43F3EB7C924EA134 (measurement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE quote ADD CONSTRAINT FK_6B71CBF4166D1F9C FOREIGN KEY (project_id) REFERENCES project (id)');
        $this->addSql('ALTER TABLE quote_line ADD CONSTRAINT FK_43F3EB7CDB805178 FOREIGN KEY (quote_id) REFERENCES quote (id)');
        $this->addSql('ALTER TABLE quote_line ADD CONSTRAINT FK_43F3EB7C3A8E60EF FOREIGN KEY (kit_id) REFERENCES kit (id)');
        $this->addSql('ALTER TABLE quote_line ADD CONSTRAINT FK_43F3EB7C924EA134 FOREIGN KEY (measurement_id) REFERENCES measurement (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE quote DROP FOREIGN KEY FK_6B71CBF4166D1F9C');
        $this->addSql('ALTER TABLE quote_line DROP FOREIGN KEY FK_43F3EB7CDB805178');
        $this->addSql('ALTER TABLE quote_line DROP FOREIGN KEY FK_43F3EB7C3A8E60EF');
        $this->addSql('ALTER TABLE quote_line DROP FOREIGN KEY FK_43F3EB7C924EA134');
        $this->addSql('DROP TABLE quote');
        $this->addSql('DROP TABLE quote_line');
    }
}
