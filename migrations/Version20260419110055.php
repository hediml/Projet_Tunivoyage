<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260419110055 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE bad_words CHANGE is_active is_active TINYINT DEFAULT 1 NOT NULL, CHANGE action action VARCHAR(50) DEFAULT \'replace\' NOT NULL');
        $this->addSql('DROP INDEX word ON bad_words');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BDA326ECC3F17511 ON bad_words (word)');
        $this->addSql('ALTER TABLE posts DROP detected_landmark, DROP landmark_latitude, DROP landmark_longitude, DROP detected_location');
        $this->addSql('ALTER TABLE users CHANGE password password VARCHAR(255) NOT NULL, CHANGE verificationCode verificationCode VARCHAR(10) DEFAULT NULL, CHANGE isVerified isVerified TINYINT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE bad_words CHANGE is_active is_active TINYINT DEFAULT 1, CHANGE action action VARCHAR(50) DEFAULT \'replace\'');
        $this->addSql('DROP INDEX uniq_bda326ecc3f17511 ON bad_words');
        $this->addSql('CREATE UNIQUE INDEX word ON bad_words (word)');
        $this->addSql('ALTER TABLE posts ADD detected_landmark VARCHAR(255) DEFAULT NULL, ADD landmark_latitude DOUBLE PRECISION DEFAULT NULL, ADD landmark_longitude DOUBLE PRECISION DEFAULT NULL, ADD detected_location VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE users CHANGE password password VARCHAR(100) NOT NULL, CHANGE verificationCode verificationCode VARCHAR(255) DEFAULT NULL, CHANGE isVerified isVerified TINYINT DEFAULT 0');
    }
}
