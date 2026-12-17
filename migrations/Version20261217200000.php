<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Les commandes acceptées avant le mois 5 n'ont pas de livreur et n'en auront jamais : elles sont considérées
 * comme livrées, sans heure de livraison puisqu'on ne la connaît pas.
 */
final class Version20261217200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mois 5 et 6 : livreurs, courses, repas récupéré et commande livrée';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE courier (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, available_since DATETIME DEFAULT NULL, account_id INT NOT NULL, UNIQUE INDEX UNIQ_CF134C7C9B6B5FBA (account_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE delivery (id INT AUTO_INCREMENT NOT NULL, order_id INT NOT NULL, status VARCHAR(20) NOT NULL, requested_at DATETIME NOT NULL, assigned_at DATETIME DEFAULT NULL, ended_at DATETIME DEFAULT NULL, courier_id INT DEFAULT NULL, INDEX idx_delivery_status (status), UNIQUE INDEX uniq_delivery_order (order_id), INDEX IDX_3781EC10E3D8151C (courier_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE courier ADD CONSTRAINT FK_CF134C7C9B6B5FBA FOREIGN KEY (account_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE delivery ADD CONSTRAINT FK_3781EC10E3D8151C FOREIGN KEY (courier_id) REFERENCES courier (id)');
        $this->addSql('ALTER TABLE customer_order ADD picked_up_at DATETIME DEFAULT NULL, ADD delivered_at DATETIME DEFAULT NULL');
        $this->addSql("UPDATE customer_order SET status = 'livree' WHERE status = 'acceptee'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE customer_order SET status = 'acceptee' WHERE status IN ('recuperee', 'livree')");
        $this->addSql('ALTER TABLE customer_order DROP picked_up_at, DROP delivered_at');
        $this->addSql('DROP TABLE delivery');
        $this->addSql('DROP TABLE courier');
    }
}
