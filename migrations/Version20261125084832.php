<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261125084832 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE measurement CHANGE wall_type wall_type VARCHAR(100) DEFAULT NULL, CHANGE support_condition support_condition VARCHAR(100) DEFAULT NULL, CHANGE specificities specificities LONGTEXT DEFAULT NULL, CHANGE width width DOUBLE PRECISION DEFAULT NULL, CHANGE height height DOUBLE PRECISION DEFAULT NULL, CHANGE surface_category surface_category VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE measurement ADD CONSTRAINT FK_2CE0D8117E9E4C8C FOREIGN KEY (photo_id) REFERENCES photo (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE measurement DROP FOREIGN KEY FK_2CE0D8117E9E4C8C');
        $this->addSql('ALTER TABLE measurement CHANGE surface_category surface_category VARCHAR(50) DEFAULT NULL, CHANGE wall_type wall_type VARCHAR(100) NOT NULL, CHANGE support_condition support_condition VARCHAR(100) NOT NULL, CHANGE specificities specificities LONGTEXT NOT NULL, CHANGE width width DOUBLE PRECISION NOT NULL, CHANGE height height DOUBLE PRECISION NOT NULL');
    }
}
