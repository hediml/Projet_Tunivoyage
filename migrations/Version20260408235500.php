<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260408235500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Increase messages.file_type size to support long MIME types for attachments.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE messages CHANGE file_type file_type VARCHAR(191) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE messages CHANGE file_type file_type VARCHAR(50) DEFAULT NULL');
    }
}

