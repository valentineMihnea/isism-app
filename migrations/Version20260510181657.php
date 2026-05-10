<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260510181657 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE audit_log DROP FOREIGN KEY `FK_F6E1C0F512469DE2`');
        $this->addSql('DROP INDEX IDX_F6E1C0F512469DE2 ON audit_log');
        $this->addSql('ALTER TABLE audit_log ADD new_quantity INT NOT NULL, DROP category_id, CHANGE reason reason VARCHAR(255) NOT NULL, CHANGE stock_change previous_quantity INT NOT NULL');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY `FK_D34A04AD12469DE2`');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_D34A04AD12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE product_order ADD unit_price DOUBLE PRECISION NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE audit_log ADD stock_change INT NOT NULL, ADD category_id INT DEFAULT NULL, DROP previous_quantity, DROP new_quantity, CHANGE reason reason VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT `FK_F6E1C0F512469DE2` FOREIGN KEY (category_id) REFERENCES category (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_F6E1C0F512469DE2 ON audit_log (category_id)');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_D34A04AD12469DE2');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT `FK_D34A04AD12469DE2` FOREIGN KEY (category_id) REFERENCES category (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE product_order DROP unit_price');
    }
}
