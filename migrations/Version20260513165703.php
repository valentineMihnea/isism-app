<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260513165703 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE audit_log DROP FOREIGN KEY `FK_F6E1C0F54584665A`');
        $this->addSql('ALTER TABLE audit_log DROP FOREIGN KEY `FK_F6E1C0F5D4D57CD`');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT FK_F6E1C0F54584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT FK_F6E1C0F5D4D57CD FOREIGN KEY (staff_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE product_order DROP FOREIGN KEY `FK_5475E8C44584665A`');
        $this->addSql('ALTER TABLE product_order ADD CONSTRAINT FK_5475E8C44584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE purchase_order DROP FOREIGN KEY `FK_21E210B26F8DDD17`');
        $this->addSql('ALTER TABLE purchase_order ADD CONSTRAINT FK_21E210B26F8DDD17 FOREIGN KEY (received_by_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE audit_log DROP FOREIGN KEY FK_F6E1C0F54584665A');
        $this->addSql('ALTER TABLE audit_log DROP FOREIGN KEY FK_F6E1C0F5D4D57CD');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT `FK_F6E1C0F54584665A` FOREIGN KEY (product_id) REFERENCES product (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT `FK_F6E1C0F5D4D57CD` FOREIGN KEY (staff_id) REFERENCES warehouse_staff (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE product_order DROP FOREIGN KEY FK_5475E8C44584665A');
        $this->addSql('ALTER TABLE product_order ADD CONSTRAINT `FK_5475E8C44584665A` FOREIGN KEY (product_id) REFERENCES product (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE purchase_order DROP FOREIGN KEY FK_21E210B26F8DDD17');
        $this->addSql('ALTER TABLE purchase_order ADD CONSTRAINT `FK_21E210B26F8DDD17` FOREIGN KEY (received_by_id) REFERENCES warehouse_staff (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
    }
}
