<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Les commandes passées avant le mois 4 n'attendaient aucune réponse : elles sont considérées comme acceptées.
 * Sans cela, elles seraient toutes annulées pour délai dépassé.
 */
final class Version20261217190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mois 4 : le restaurant accepte chaque commande dans les 3 minutes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE customer_order ADD status VARCHAR(20) DEFAULT 'acceptee' NOT NULL, ADD accepted_at DATETIME DEFAULT NULL, ADD cancelled_at DATETIME DEFAULT NULL, ADD cancellation_cause VARCHAR(20) DEFAULT NULL, ADD refunded_amount INT DEFAULT 0 NOT NULL");
        $this->addSql('UPDATE customer_order SET accepted_at = placed_at');
        $this->addSql('ALTER TABLE customer_order ALTER status DROP DEFAULT, ALTER refunded_amount DROP DEFAULT');
        $this->addSql('CREATE INDEX idx_order_status_placed_at ON customer_order (status, placed_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_order_status_placed_at ON customer_order');
        $this->addSql('ALTER TABLE customer_order DROP status, DROP accepted_at, DROP cancelled_at, DROP cancellation_cause, DROP refunded_amount');
    }
}
