<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return "Mois 3 : jetons de connexion de l'application mobile";
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE access_token (id INT AUTO_INCREMENT NOT NULL, hash VARCHAR(64) NOT NULL, expires_at DATETIME NOT NULL, account_id INT NOT NULL, UNIQUE INDEX UNIQ_B6A2DD68D1B862B8 (hash), INDEX IDX_B6A2DD689B6B5FBA (account_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE access_token ADD CONSTRAINT FK_B6A2DD689B6B5FBA FOREIGN KEY (account_id) REFERENCES `user` (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE access_token');
    }
}
