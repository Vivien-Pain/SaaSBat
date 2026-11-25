<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261125075547 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE kit DROP FOREIGN KEY `FK_58949818979B1AD6`');
        $this->addSql('DROP INDEX IDX_58949818979B1AD6 ON kit');
        $this->addSql('ALTER TABLE kit CHANGE company_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE kit ADD CONSTRAINT FK_58949818A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_58949818A76ED395 ON kit (user_id)');
        $this->addSql('ALTER TABLE material DROP FOREIGN KEY `FK_7CBE7595979B1AD6`');
        $this->addSql('DROP INDEX IDX_7CBE7595979B1AD6 ON material');
        $this->addSql('ALTER TABLE material CHANGE company_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE material ADD CONSTRAINT FK_7CBE7595A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_7CBE7595A76ED395 ON material (user_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE kit DROP FOREIGN KEY FK_58949818A76ED395');
        $this->addSql('DROP INDEX IDX_58949818A76ED395 ON kit');
        $this->addSql('ALTER TABLE kit CHANGE user_id company_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE kit ADD CONSTRAINT `FK_58949818979B1AD6` FOREIGN KEY (company_id) REFERENCES company (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_58949818979B1AD6 ON kit (company_id)');
        $this->addSql('ALTER TABLE material DROP FOREIGN KEY FK_7CBE7595A76ED395');
        $this->addSql('DROP INDEX IDX_7CBE7595A76ED395 ON material');
        $this->addSql('ALTER TABLE material CHANGE user_id company_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE material ADD CONSTRAINT `FK_7CBE7595979B1AD6` FOREIGN KEY (company_id) REFERENCES company (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_7CBE7595979B1AD6 ON material (company_id)');
    }
}
