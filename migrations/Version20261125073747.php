<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261125073747 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE kit ADD company_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE kit ADD CONSTRAINT FK_58949818979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id)');
        $this->addSql('CREATE INDEX IDX_58949818979B1AD6 ON kit (company_id)');
        $this->addSql('ALTER TABLE material ADD company_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE material ADD CONSTRAINT FK_7CBE7595979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id)');
        $this->addSql('CREATE INDEX IDX_7CBE7595979B1AD6 ON material (company_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE kit DROP FOREIGN KEY FK_58949818979B1AD6');
        $this->addSql('DROP INDEX IDX_58949818979B1AD6 ON kit');
        $this->addSql('ALTER TABLE kit DROP company_id');
        $this->addSql('ALTER TABLE material DROP FOREIGN KEY FK_7CBE7595979B1AD6');
        $this->addSql('DROP INDEX IDX_7CBE7595979B1AD6 ON material');
        $this->addSql('ALTER TABLE material DROP company_id');
    }
}
