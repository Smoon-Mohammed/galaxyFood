<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Les commandes du mois 1 ont été payées sans livraison ni réduction : elles gardent 0 dans les deux colonnes. */
final class Version20261217180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mois 2 : frais de livraison et codes promo';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE promotion (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(20) NOT NULL, amount INT NOT NULL, UNIQUE INDEX UNIQ_C11D7DD177153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE promo_code_use (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(20) NOT NULL, customer_id INT NOT NULL, order_id INT NOT NULL, UNIQUE INDEX uniq_promo_code_per_customer (code, customer_id), UNIQUE INDEX uniq_promo_code_per_order (order_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE customer_order ADD discount INT DEFAULT 0 NOT NULL, ADD delivery_fee INT DEFAULT 0 NOT NULL, ADD promo_code VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE customer_order ALTER discount DROP DEFAULT, ALTER delivery_fee DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE customer_order DROP discount, DROP delivery_fee, DROP promo_code');
        $this->addSql('DROP TABLE promo_code_use');
        $this->addSql('DROP TABLE promotion');
    }
}
