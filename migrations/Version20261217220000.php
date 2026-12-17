<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mois 7 : annulation par le client et dédommagement du livreur';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE customer_order ADD cancellation_reason VARCHAR(30) DEFAULT NULL');
        $this->addSql('ALTER TABLE delivery ADD courier_compensation INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE delivery ALTER courier_compensation DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE delivery DROP courier_compensation');
        $this->addSql('ALTER TABLE customer_order DROP cancellation_reason');
    }
}
