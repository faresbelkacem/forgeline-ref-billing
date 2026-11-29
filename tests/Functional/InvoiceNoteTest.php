<?php

namespace App\Tests\Functional;

use Doctrine\DBAL\Connection;

final class InvoiceNoteTest extends DatabaseTestCase
{
    public function testMigrationAddsNullableNoteColumn(): void
    {
        static::createClient();
        $this->migrateAndSeed();

        $columns = $this->connection()->fetchAllAssociative('PRAGMA table_info(invoices)');
        $note = array_values(array_filter(
            $columns,
            static fn (array $column): bool => 'note' === $column['name'],
        ));

        self::assertCount(1, $note);
        self::assertSame('TEXT', strtoupper((string) $note[0]['type']));
        self::assertSame(0, (int) $note[0]['notnull']);
    }

    public function testSavedNoteAppearsAboveThePaymentHistoryTable(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();
        $this->setNote('INV-1002', 'Pay within 14 days.');

        $crawler = $client->request('GET', '/customers/acme/invoices');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('section[data-number="INV-1002"] p.invoice-note', 'Pay within 14 days.');
        self::assertCount(1, $crawler->filterXPath('//section[@data-number="INV-1002"]/p[contains(@class, "invoice-note")][following-sibling::table]'));
    }

    public function testInvoiceWithoutNoteShowsNoNoteParagraph(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();

        $crawler = $client->request('GET', '/customers/acme/invoices');

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('section[data-number="INV-1001"] p.invoice-note'));
        self::assertCount(0, $crawler->filter('section[data-number="INV-1002"] p.invoice-note'));
        self::assertCount(0, $crawler->filter('section[data-number="INV-1003"] p.invoice-note'));
    }

    private function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }

    private function setNote(string $number, string $note): void
    {
        $this->connection()->executeStatement(
            'UPDATE invoices SET note = :note WHERE number = :number',
            ['note' => $note, 'number' => $number],
        );
    }
}
