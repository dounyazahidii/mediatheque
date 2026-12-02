<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202120516 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le suivi des inscriptions sans désactiver les comptes existants.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE compte ADD acces_valide TINYINT DEFAULT 1 NOT NULL, ADD nom_inscription VARCHAR(150) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE compte DROP acces_valide, DROP nom_inscription');
    }
}
