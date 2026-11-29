<?php

namespace App\Tests\Functional;

use App\Repository\InvoiceRepository;
use Doctrine\DBAL\Connection;

final class InvoiceNoteTest extends DatabaseTestCase
{
    private const EXAMPLE_NOTE = 'Thank you for your business. Payment is due within 30 days.';

    public function testSeededInvoiceShowsItsNoteDirectlyUnderTheInvoice(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();

        $crawler = $client->request('GET', '/customers/acme/invoices');

        self::assertResponseIsSuccessful();
        $section = $crawler->filter('section[data-number="INV-1001"]');
        self::assertCount(1, $section);
        self::assertCount(1, $section->filter('h2 + .invoice-note'));
        self::assertSame('Note: '.self::EXAMPLE_NOTE, $section->filter('.invoice-note')->text());
    }

    public function testInvoiceWithoutNoteShowsNoNoteLine(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();

        $crawler = $client->request('GET', '/customers/acme/invoices');

        $section = $crawler->filter('section[data-number="INV-1002"]');
        self::assertCount(1, $section);
        self::assertCount(0, $section->filter('.invoice-note'));
        self::assertStringNotContainsString('Note', $section->text());
    }

    public function testSavedNoteIsShownExactlyIncludingPunctuation(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();
        $note = 'Payment due 15/12; quote "INV-2001" & thanks!';

        self::getContainer()->get(InvoiceRepository::class)
            ->addInvoice('INV-2001', 'notes', 5000, 'EUR', '2026-11-20', $note);

        $crawler = $client->request('GET', '/customers/notes/invoices');

        $section = $crawler->filter('section[data-number="INV-2001"]');
        self::assertSame('Note: '.$note, $section->filter('.invoice-note')->text());
    }

    public function testEachInvoiceShowsItsOwnNote(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();
        $invoices = self::getContainer()->get(InvoiceRepository::class);

        $invoices->addInvoice('INV-3001', 'notes', 1000, 'EUR', '2026-11-20', 'First note.');
        $invoices->addInvoice('INV-3002', 'notes', 2000, 'EUR', '2026-11-21', 'Second note.');

        $crawler = $client->request('GET', '/customers/notes/invoices');

        self::assertSame('Note: First note.', $crawler->filter('section[data-number="INV-3001"] .invoice-note')->text());
        self::assertSame('Note: Second note.', $crawler->filter('section[data-number="INV-3002"] .invoice-note')->text());
    }

    public function testAddingNoteChangesNothingElseOnTheInvoice(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();
        $invoices = self::getContainer()->get(InvoiceRepository::class);
        $id = $invoices->addInvoice('INV-4001', 'unchanged', 1999, 'USD', '2026-08-15');
        $invoices->addPayment($id, 1999, 'failed', 'Card expired', '2026-08-16 10:00:00');
        $invoices->addPayment($id, 1999, 'succeeded', null, '2026-08-17 10:00:00');

        $before = $invoices->historyFor('unchanged')[0];
        $invoices->addNoteIfMissing('INV-4001', 'Paid after a retry.');
        $after = $invoices->historyFor('unchanged')[0];

        self::assertNull($before['note']);
        self::assertSame('Paid after a retry.', $after['note']);
        foreach (['number', 'amount_cents', 'currency', 'issued_on', 'status', 'payments'] as $key) {
            self::assertSame($before[$key], $after[$key], $key);
        }

        $crawler = $client->request('GET', '/customers/unchanged/invoices');
        $section = $crawler->filter('section[data-number="INV-4001"]');
        $heading = $section->filter('h2')->text();
        self::assertStringContainsString('INV-4001 - 19.99 USD', $heading);
        self::assertStringContainsString('paid, issued 2026-08-15', $heading);
        self::assertCount(1, $section->filter('tr.payment-failed'));
        self::assertCount(1, $section->filter('tr.payment-succeeded'));
    }

    public function testInvoiceSavedWithoutNoteStillAppearsUnchanged(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();
        $invoices = self::getContainer()->get(InvoiceRepository::class);
        $id = $invoices->addInvoice('INV-OLD-7', 'legacy', 7500, 'EUR', '2026-01-10');
        $invoices->addPayment($id, 7500, 'succeeded', null, '2026-01-11 09:00:00');

        $crawler = $client->request('GET', '/customers/legacy/invoices');

        self::assertResponseIsSuccessful();
        $section = $crawler->filter('section[data-number="INV-OLD-7"]');
        self::assertCount(1, $section);
        $heading = $section->filter('h2')->text();
        self::assertStringContainsString('INV-OLD-7 - 75.00 EUR', $heading);
        self::assertStringContainsString('paid, issued 2026-01-10', $heading);
        self::assertCount(1, $section->filter('tr.payment-succeeded'));
        self::assertCount(0, $section->filter('.invoice-note'));
    }

    public function testSeedTopsUpMissingExampleNoteInPlaceAndKeepsExistingNotes(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();
        $db = self::getContainer()->get(Connection::class);
        $db->executeStatement('UPDATE invoices SET note = NULL');
        $db->executeStatement('UPDATE invoices SET note = ? WHERE number = ?', ['Keep this note, unchanged.', 'INV-1002']);

        $this->runConsoleCommand('app:seed');

        self::assertSame(3, (int) $db->fetchOne('SELECT COUNT(*) FROM invoices'));
        self::assertSame(self::EXAMPLE_NOTE, $db->fetchOne('SELECT note FROM invoices WHERE number = ?', ['INV-1001']));
        self::assertSame('Keep this note, unchanged.', $db->fetchOne('SELECT note FROM invoices WHERE number = ?', ['INV-1002']));
        self::assertNull($db->fetchOne('SELECT note FROM invoices WHERE number = ?', ['INV-1003']));

        $invoicesBefore = $db->fetchAllAssociative('SELECT id, number, amount_cents, currency, issued_on, note FROM invoices ORDER BY id');
        $paymentsBefore = $db->fetchAllAssociative('SELECT * FROM payments ORDER BY id');

        $this->runConsoleCommand('app:seed');

        self::assertSame($invoicesBefore, $db->fetchAllAssociative('SELECT id, number, amount_cents, currency, issued_on, note FROM invoices ORDER BY id'));
        self::assertSame($paymentsBefore, $db->fetchAllAssociative('SELECT * FROM payments ORDER BY id'));
    }

    public function testHistoryHasNoInvoiceCreationControls(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();

        $crawler = $client->request('GET', '/customers/acme/invoices');

        self::assertCount(0, $crawler->filter('form, input, textarea, select, button'));
        self::assertCount(0, $crawler->filter('a[href*="invoice"]'));
    }
}
