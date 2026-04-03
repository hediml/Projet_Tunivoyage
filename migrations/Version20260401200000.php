<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260401200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create users table with proper auto-increment primary key';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS users (
            id_user INT AUTO_INCREMENT NOT NULL PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(20),
            PhotoProfil VARCHAR(255),
            verificationCode VARCHAR(10),
            isVerified BOOLEAN DEFAULT 0,
            verification_code_expires_at DATETIME,
            created_at DATETIME,
            INDEX idx_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS users');
    }
}
