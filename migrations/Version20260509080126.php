<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260509080126 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE purchase_order ADD date_completed DATETIME DEFAULT NULL, ADD received_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE purchase_order ADD CONSTRAINT FK_21E210B26F8DDD17 FOREIGN KEY (received_by_id) REFERENCES warehouse_staff (id)');
        $this->addSql('CREATE INDEX IDX_21E210B26F8DDD17 ON purchase_order (received_by_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE purchase_order DROP FOREIGN KEY FK_21E210B26F8DDD17');
        $this->addSql('DROP INDEX IDX_21E210B26F8DDD17 ON purchase_order');
        $this->addSql('ALTER TABLE purchase_order DROP date_completed, DROP received_by_id');
    }
}
