<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260505101650 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user_destination_favorite DROP FOREIGN KEY `FK_88549D97816C6140`');
        $this->addSql('ALTER TABLE user_destination_favorite DROP FOREIGN KEY `FK_88549D97A76ED395`');
        $this->addSql('DROP TABLE user_destination_favorite');
        $this->addSql('ALTER TABLE users CHANGE password password VARCHAR(100) NOT NULL, CHANGE verificationCode verificationCode VARCHAR(255) DEFAULT NULL, CHANGE isVerified isVerified INT DEFAULT 0 NOT NULL, CHANGE face_vector face_vector LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE user_destination_favorite (user_id INT NOT NULL, destination_id INT NOT NULL, INDEX IDX_88549D97A76ED395 (user_id), INDEX IDX_88549D97816C6140 (destination_id), PRIMARY KEY (user_id, destination_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_general_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE user_destination_favorite ADD CONSTRAINT `FK_88549D97816C6140` FOREIGN KEY (destination_id) REFERENCES destination (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_destination_favorite ADD CONSTRAINT `FK_88549D97A76ED395` FOREIGN KEY (user_id) REFERENCES users (id_user) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE users CHANGE password password VARCHAR(255) NOT NULL, CHANGE isVerified isVerified TINYINT DEFAULT NULL, CHANGE verificationCode verificationCode VARCHAR(10) DEFAULT NULL, CHANGE face_vector face_vector TEXT DEFAULT NULL');
    }
}
