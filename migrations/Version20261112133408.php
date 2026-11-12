<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261112133408 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE kit (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, labor_time DOUBLE PRECISION NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE kit_material (id INT AUTO_INCREMENT NOT NULL, quantity DOUBLE PRECISION NOT NULL, kit_id INT NOT NULL, material_id INT NOT NULL, INDEX IDX_4259A76D3A8E60EF (kit_id), INDEX IDX_4259A76DE308AC6F (material_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE material (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, unit VARCHAR(50) NOT NULL, unit_price NUMERIC(10, 2) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE kit_material ADD CONSTRAINT FK_4259A76D3A8E60EF FOREIGN KEY (kit_id) REFERENCES kit (id)');
        $this->addSql('ALTER TABLE kit_material ADD CONSTRAINT FK_4259A76DE308AC6F FOREIGN KEY (material_id) REFERENCES material (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE kit_material DROP FOREIGN KEY FK_4259A76D3A8E60EF');
        $this->addSql('ALTER TABLE kit_material DROP FOREIGN KEY FK_4259A76DE308AC6F');
        $this->addSql('DROP TABLE kit');
        $this->addSql('DROP TABLE kit_material');
        $this->addSql('DROP TABLE material');
    }
}
