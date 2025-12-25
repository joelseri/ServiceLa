<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251219003000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add indexes on booking(status, created_at) and provider(status)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_booking_status ON booking (status)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_booking_created_at ON booking (created_at)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_provider_status ON provider (status)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IF EXISTS idx_booking_status');
        $this->addSql('DROP INDEX IF EXISTS idx_booking_created_at');
        $this->addSql('DROP INDEX IF EXISTS idx_provider_status');
    }
}
