<?php

namespace App\Tests\Functional;

use App\Repository\InvoiceRepository;

final class InvoicePurchaseOrderNumberTest extends DatabaseTestCase
{
    public function testInvoiceWithoutPurchaseOrderNumberShowsNoPurchaseOrderLine(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();
        $invoices = self::getContainer()->get(InvoiceRepository::class);
        $invoices->addInvoice('INV-5001', 'orders', 1000, 'EUR', '2026-11-20');

        $crawler = $client->request('GET', '/customers/orders/invoices');

        $section = $crawler->filter('section[data-number="INV-5001"]');
        self::assertCount(1, $section);
        self::assertCount(0, $section->filter('.invoice-purchase-order-number'));
        self::assertStringNotContainsString('PO number:', $section->text());
    }

    public function testPurchaseOrderNumberIsShownDirectlyBelowTheInvoiceNote(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();
        $invoices = self::getContainer()->get(InvoiceRepository::class);
        $invoices->addInvoice('INV-5002', 'orders', 2000, 'EUR', '2026-11-21', 'Deliver in two parts.', 'PO-778899');

        $crawler = $client->request('GET', '/customers/orders/invoices');

        $section = $crawler->filter('section[data-number="INV-5002"]');
        self::assertCount(1, $section);
        self::assertSame('Note: Deliver in two parts.', $section->filter('.invoice-note')->text());
        self::assertSame('PO number: PO-778899', $section->filter('.invoice-purchase-order-number')->text());
        self::assertCount(1, $section->filter('.invoice-note + .invoice-purchase-order-number'));
    }

    public function testExistingInvoicesWithoutPurchaseOrderNumbersDisplayAsBefore(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();

        $crawler = $client->request('GET', '/customers/acme/invoices');

        self::assertResponseIsSuccessful();
        self::assertCount(3, $crawler->filter('section.invoice'));
        self::assertCount(0, $crawler->filter('.invoice-purchase-order-number'));
        self::assertStringNotContainsString('PO number:', $crawler->filter('body')->text());
        self::assertSame(
            'Note: Thank you for your business. Payment is due within 30 days.',
            $crawler->filter('section[data-number="INV-1001"] .invoice-note')->text(),
        );
    }

    public function testHistoryCarriesThePurchaseOrderNumberOnlyWhenSet(): void
    {
        static::createClient();
        $this->migrateAndSeed();
        $invoices = self::getContainer()->get(InvoiceRepository::class);

        $invoices->addInvoice('INV-5003', 'orders', 3000, 'EUR', '2026-11-22');
        $invoices->addInvoice('INV-5004', 'orders', 4000, 'EUR', '2026-11-23', null, 'PO-123456');

        $history = $invoices->historyFor('orders');

        self::assertSame('PO-123456', $history[0]['purchase_order_number']);
        self::assertNull($history[1]['purchase_order_number']);
    }
}
