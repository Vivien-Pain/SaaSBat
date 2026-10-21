<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261021065516 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE measurement (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, wall_type VARCHAR(100) NOT NULL, support_condition VARCHAR(100) NOT NULL, specificities LONGTEXT NOT NULL, width DOUBLE PRECISION NOT NULL, height DOUBLE PRECISION NOT NULL, calculated_area DOUBLE PRECISION NOT NULL, zone_id INT NOT NULL, photo_id INT DEFAULT NULL, INDEX IDX_2CE0D8119F2C3FAB (zone_id), INDEX IDX_2CE0D8117E9E4C8C (photo_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE measurement ADD CONSTRAINT FK_2CE0D8119F2C3FAB FOREIGN KEY (zone_id) REFERENCES zone (id)');
        $this->addSql('ALTER TABLE measurement ADD CONSTRAINT FK_2CE0D8117E9E4C8C FOREIGN KEY (photo_id) REFERENCES photo (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE measurement DROP FOREIGN KEY FK_2CE0D8119F2C3FAB');
        $this->addSql('ALTER TABLE measurement DROP FOREIGN KEY FK_2CE0D8117E9E4C8C');
        $this->addSql('DROP TABLE measurement');
    }
}
