<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260417221000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create bad_words table and seed a starter moderation list.';
    }

    public function up(Schema $schema): void
    {
        $shouldSeed = false;

        if (!$schema->hasTable('bad_words')) {
            $table = $schema->createTable('bad_words');
            $table->addColumn('id', 'integer', ['autoincrement' => true]);
            $table->addColumn('word', 'string', ['length' => 100]);
            $table->addColumn('is_active', 'boolean', ['default' => true]);
            $table->addColumn('action', 'string', ['length' => 50, 'default' => 'replace']);
            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['word'], 'uniq_bad_words_word');
            $shouldSeed = true;
        }

        if ($shouldSeed) {
            $this->addSql("INSERT INTO bad_words (word, is_active, action) VALUES ('merde', true, 'replace')");
            $this->addSql("INSERT INTO bad_words (word, is_active, action) VALUES ('putain', true, 'replace')");
            $this->addSql("INSERT INTO bad_words (word, is_active, action) VALUES ('con', true, 'replace')");
            $this->addSql("INSERT INTO bad_words (word, is_active, action) VALUES ('connard', true, 'block')");
            $this->addSql("INSERT INTO bad_words (word, is_active, action) VALUES ('connasse', true, 'block')");
            $this->addSql("INSERT INTO bad_words (word, is_active, action) VALUES ('fuck', true, 'replace')");
            $this->addSql("INSERT INTO bad_words (word, is_active, action) VALUES ('shit', true, 'replace')");
            $this->addSql("INSERT INTO bad_words (word, is_active, action) VALUES ('bitch', true, 'block')");
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->hasTable('bad_words')) {
            $schema->dropTable('bad_words');
        }
    }
}
