<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Baseline migration: imports the current schema as-is.
 *
 * We reuse the existing database schema (tunivoyagee) for users/forum/messages.
 * Diff-based migrations can be destructive when the DB already contains legacy
 * columns/constraints; this baseline avoids dropping anything.
 */
final class Version20260408141000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Baseline for existing tunivoyagee schema (Symfony 6.4 Doctrine).';
    }

    public function up(Schema $schema): void
    {
        // no-op
    }

    public function down(Schema $schema): void
    {
        // no-op
    }
}

