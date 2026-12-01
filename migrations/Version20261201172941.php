<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201172941 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE adherent (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, email VARCHAR(180) NOT NULL, fin_abonnement DATETIME NOT NULL, formule_id INT NOT NULL, UNIQUE INDEX uniq_adherent_email (email), INDEX IDX_90D3F0602A68F4D1 (formule_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE compte (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, role VARCHAR(24) NOT NULL, password VARCHAR(255) NOT NULL, adherent_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_CFF65260E7927C74 (email), UNIQUE INDEX UNIQ_CFF6526025F06C53 (adherent_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contributeur (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(180) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contribution (id INT AUTO_INCREMENT NOT NULL, role VARCHAR(22) NOT NULL, edition_id INT NOT NULL, contributeur_id INT NOT NULL, UNIQUE INDEX uniq_contribution (edition_id, contributeur_id, role), INDEX IDX_EA351E1574281A5E (edition_id), INDEX IDX_EA351E15B903F8C2 (contributeur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE edition (id INT AUTO_INCREMENT NOT NULL, editeur VARCHAR(255) DEFAULT NULL, annee_publication INT DEFAULT NULL, isbn VARCHAR(13) DEFAULT NULL, couverture_url VARCHAR(500) DEFAULT NULL, oeuvre_id INT NOT NULL, UNIQUE INDEX uniq_edition_isbn (isbn), INDEX IDX_A891181F88194DE8 (oeuvre_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE exemplaire (id INT AUTO_INCREMENT NOT NULL, code_inventaire VARCHAR(45) NOT NULL, etat VARCHAR(12) NOT NULL, edition_id INT NOT NULL, site_id INT NOT NULL, UNIQUE INDEX uniq_exemplaire_inventaire (code_inventaire), INDEX IDX_5EF83C9274281A5E (edition_id), INDEX IDX_5EF83C92F6BD1646 (site_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE formule_abonnement (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, maximum_prets INT NOT NULL, duree_pret_jours INT NOT NULL, penalite_journaliere_centimes INT NOT NULL, UNIQUE INDEX uniq_formule_nom (nom), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE oeuvre (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, type_document VARCHAR(20) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE pret (id INT AUTO_INCREMENT NOT NULL, date_pret DATETIME NOT NULL, date_retour_prevue DATETIME NOT NULL, date_retour_effective DATETIME DEFAULT NULL, issue VARCHAR(12) DEFAULT NULL, penalite_centimes INT NOT NULL, tarif_retard_centimes INT NOT NULL, adherent_id INT NOT NULL, exemplaire_id INT NOT NULL, INDEX IDX_52ECE97925F06C53 (adherent_id), INDEX IDX_52ECE9795843AA21 (exemplaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, demandee_le DATETIME NOT NULL, limite_retrait DATETIME DEFAULT NULL, statut VARCHAR(14) NOT NULL, adherent_id INT NOT NULL, edition_id INT NOT NULL, site_retrait_id INT NOT NULL, exemplaire_id INT DEFAULT NULL, INDEX IDX_42C8495525F06C53 (adherent_id), INDEX IDX_42C8495574281A5E (edition_id), INDEX IDX_42C849555EF1CABF (site_retrait_id), INDEX IDX_42C849555843AA21 (exemplaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE site (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, adresse VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE transfert (id INT AUTO_INCREMENT NOT NULL, depart_le DATETIME NOT NULL, recu_le DATETIME DEFAULT NULL, exemplaire_id INT NOT NULL, site_depart_id INT NOT NULL, site_arrivee_id INT NOT NULL, reservation_id INT DEFAULT NULL, INDEX IDX_1E4EACBB5843AA21 (exemplaire_id), INDEX IDX_1E4EACBBC808883E (site_depart_id), INDEX IDX_1E4EACBBCAF9F187 (site_arrivee_id), INDEX IDX_1E4EACBBB83297E7 (reservation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE adherent ADD CONSTRAINT FK_90D3F0602A68F4D1 FOREIGN KEY (formule_id) REFERENCES formule_abonnement (id)');
        $this->addSql('ALTER TABLE compte ADD CONSTRAINT FK_CFF6526025F06C53 FOREIGN KEY (adherent_id) REFERENCES adherent (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E1574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE contribution ADD CONSTRAINT FK_EA351E15B903F8C2 FOREIGN KEY (contributeur_id) REFERENCES contributeur (id)');
        $this->addSql('ALTER TABLE edition ADD CONSTRAINT FK_A891181F88194DE8 FOREIGN KEY (oeuvre_id) REFERENCES oeuvre (id)');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT FK_5EF83C9274281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE exemplaire ADD CONSTRAINT FK_5EF83C92F6BD1646 FOREIGN KEY (site_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE pret ADD CONSTRAINT FK_52ECE97925F06C53 FOREIGN KEY (adherent_id) REFERENCES adherent (id)');
        $this->addSql('ALTER TABLE pret ADD CONSTRAINT FK_52ECE9795843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495525F06C53 FOREIGN KEY (adherent_id) REFERENCES adherent (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849555EF1CABF FOREIGN KEY (site_retrait_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849555843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBB5843AA21 FOREIGN KEY (exemplaire_id) REFERENCES exemplaire (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBBC808883E FOREIGN KEY (site_depart_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBBCAF9F187 FOREIGN KEY (site_arrivee_id) REFERENCES site (id)');
        $this->addSql('ALTER TABLE transfert ADD CONSTRAINT FK_1E4EACBBB83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE adherent DROP FOREIGN KEY FK_90D3F0602A68F4D1');
        $this->addSql('ALTER TABLE compte DROP FOREIGN KEY FK_CFF6526025F06C53');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E1574281A5E');
        $this->addSql('ALTER TABLE contribution DROP FOREIGN KEY FK_EA351E15B903F8C2');
        $this->addSql('ALTER TABLE edition DROP FOREIGN KEY FK_A891181F88194DE8');
        $this->addSql('ALTER TABLE exemplaire DROP FOREIGN KEY FK_5EF83C9274281A5E');
        $this->addSql('ALTER TABLE exemplaire DROP FOREIGN KEY FK_5EF83C92F6BD1646');
        $this->addSql('ALTER TABLE pret DROP FOREIGN KEY FK_52ECE97925F06C53');
        $this->addSql('ALTER TABLE pret DROP FOREIGN KEY FK_52ECE9795843AA21');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495525F06C53');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495574281A5E');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849555EF1CABF');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849555843AA21');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBB5843AA21');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBBC808883E');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBBCAF9F187');
        $this->addSql('ALTER TABLE transfert DROP FOREIGN KEY FK_1E4EACBBB83297E7');
        $this->addSql('DROP TABLE adherent');
        $this->addSql('DROP TABLE compte');
        $this->addSql('DROP TABLE contributeur');
        $this->addSql('DROP TABLE contribution');
        $this->addSql('DROP TABLE edition');
        $this->addSql('DROP TABLE exemplaire');
        $this->addSql('DROP TABLE formule_abonnement');
        $this->addSql('DROP TABLE oeuvre');
        $this->addSql('DROP TABLE pret');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE site');
        $this->addSql('DROP TABLE transfert');
    }
}
