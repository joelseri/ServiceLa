<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251219000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add isBlocked to Client';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE client ADD is_blocked BOOLEAN DEFAULT FALSE NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE client DROP is_blocked');
    }
}
