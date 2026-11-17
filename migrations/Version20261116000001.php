<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Additive only: creates the invoice and payment tables. Nothing is dropped or renamed.
 */
final class Version20261116000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create invoices and payments (additive).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE invoices (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            number VARCHAR(32) NOT NULL,
            customer VARCHAR(64) NOT NULL,
            amount_cents INTEGER NOT NULL,
            currency VARCHAR(3) NOT NULL,
            issued_on DATE NOT NULL
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_invoices_number ON invoices (number)');
        $this->addSql('CREATE INDEX idx_invoices_customer ON invoices (customer)');
        $this->addSql('CREATE TABLE payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            invoice_id INTEGER NOT NULL REFERENCES invoices (id),
            amount_cents INTEGER NOT NULL,
            status VARCHAR(16) NOT NULL,
            failure_reason VARCHAR(255) DEFAULT NULL,
            attempted_at DATETIME NOT NULL
        )');
        $this->addSql('CREATE INDEX idx_payments_invoice ON payments (invoice_id)');
    }

    public function down(Schema $schema): void
    {
        // Data changes are additive only: no destructive down step.
        $this->throwIrreversibleMigrationException('Additive migration, not reversed.');
    }
}
