<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Additive only: adds the optional purchase order number column to invoices. Nothing is dropped or renamed.
 */
final class Version20261129000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add an optional purchase order number to invoices (additive).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoices ADD COLUMN purchase_order_number VARCHAR(64) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Data changes are additive only: no destructive down step.
        $this->throwIrreversibleMigrationException('Additive migration, not reversed.');
    }
}
