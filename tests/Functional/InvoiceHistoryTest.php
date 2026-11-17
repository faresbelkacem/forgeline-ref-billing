<?php

namespace App\Tests\Functional;

final class InvoiceHistoryTest extends DatabaseTestCase
{
    public function testHistoryShowsInvoicesPaymentsAndFailedPayments(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();

        $crawler = $client->request('GET', '/customers/acme/invoices');

        self::assertResponseIsSuccessful();
        self::assertCount(3, $crawler->filter('section.invoice'));
        self::assertSelectorTextContains('section[data-number="INV-1002"]', 'Failed: Card declined');
        self::assertCount(2, $crawler->filter('tr.payment-failed'));
        self::assertCount(2, $crawler->filter('tr.payment-succeeded'));
    }

    public function testUnknownCustomerSeesEmptyHistory(): void
    {
        $client = static::createClient();
        $this->migrateAndSeed();

        $client->request('GET', '/customers/nobody/invoices');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'No invoices.');
    }

    public function testHomeRedirectsToHistory(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');
        self::assertResponseRedirects('/customers/acme/invoices');
    }
}
