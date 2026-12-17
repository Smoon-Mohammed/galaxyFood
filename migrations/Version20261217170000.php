<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Renomme sans rien effacer : les cartes et les commandes passées sont conservées. */
final class Version20261217170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Langage commun (atelier 2) : product devient dish, total devient dishes_amount';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('RENAME TABLE product TO dish');
        $this->addSql('ALTER TABLE order_line RENAME COLUMN product_id TO dish_id, RENAME COLUMN product_name TO dish_name');
        $this->addSql('ALTER TABLE dish RENAME INDEX IDX_D34A04ADB1E7706E TO IDX_957D8CB8B1E7706E');
        $this->addSql('ALTER TABLE order_line RENAME INDEX IDX_9CE58EE14584665A TO IDX_9CE58EE1148EB0CB');
        $this->addSql('ALTER TABLE customer_order RENAME COLUMN total TO dishes_amount');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE customer_order RENAME COLUMN dishes_amount TO total');
        $this->addSql('ALTER TABLE order_line RENAME INDEX IDX_9CE58EE1148EB0CB TO IDX_9CE58EE14584665A');
        $this->addSql('ALTER TABLE dish RENAME INDEX IDX_957D8CB8B1E7706E TO IDX_D34A04ADB1E7706E');
        $this->addSql('ALTER TABLE order_line RENAME COLUMN dish_id TO product_id, RENAME COLUMN dish_name TO product_name');
        $this->addSql('RENAME TABLE dish TO product');
    }
}
