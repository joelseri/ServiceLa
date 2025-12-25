<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251218044243 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE provider ADD is_verified BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE provider ADD is_premium BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE provider ADD is_top_rated BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE provider ADD is_certified BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE provider ADD verified_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE provider DROP is_verified');
        $this->addSql('ALTER TABLE provider DROP is_premium');
        $this->addSql('ALTER TABLE provider DROP is_top_rated');
        $this->addSql('ALTER TABLE provider DROP is_certified');
        $this->addSql('ALTER TABLE provider DROP verified_at');
    }
}
