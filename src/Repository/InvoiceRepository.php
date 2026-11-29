<?php

namespace App\Repository;

use Doctrine\DBAL\Connection;

final class InvoiceRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Invoice history of one customer, newest first, each invoice with all its payments
     * (succeeded and failed) in the order they were attempted.
     *
     * @return list<array{id:int,number:string,amount_cents:int,currency:string,issued_on:string,note:string|null,purchase_order_number:string|null,status:string,payments:list<array<string,mixed>>}>
     */
    public function historyFor(string $customer): array
    {
        $invoices = $this->db->fetchAllAssociative(
            'SELECT id, number, amount_cents, currency, issued_on, note, purchase_order_number FROM invoices WHERE customer = :c ORDER BY issued_on DESC, id DESC',
            ['c' => $customer],
        );

        foreach ($invoices as &$invoice) {
            $invoice['id'] = (int) $invoice['id'];
            $invoice['amount_cents'] = (int) $invoice['amount_cents'];
            $invoice['payments'] = $this->db->fetchAllAssociative(
                'SELECT id, amount_cents, status, failure_reason, attempted_at FROM payments WHERE invoice_id = :i ORDER BY attempted_at, id',
                ['i' => $invoice['id']],
            );
            $paid = array_sum(array_map(
                static fn (array $p): int => 'succeeded' === $p['status'] ? (int) $p['amount_cents'] : 0,
                $invoice['payments'],
            ));
            $invoice['status'] = $paid >= $invoice['amount_cents'] ? 'paid' : 'unpaid';
        }

        return $invoices;
    }

    public function addInvoice(string $number, string $customer, int $amountCents, string $currency, string $issuedOn, ?string $note = null, ?string $purchaseOrderNumber = null): int
    {
        $this->db->insert('invoices', [
            'number' => $number,
            'customer' => $customer,
            'amount_cents' => $amountCents,
            'currency' => $currency,
            'issued_on' => $issuedOn,
            'note' => $note,
            'purchase_order_number' => $purchaseOrderNumber,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function addNoteIfMissing(string $number, string $note): void
    {
        $this->db->executeStatement(
            'UPDATE invoices SET note = :note WHERE number = :number AND note IS NULL',
            ['note' => $note, 'number' => $number],
        );
    }

    public function addPayment(int $invoiceId, int $amountCents, string $status, ?string $failureReason, string $attemptedAt): void
    {
        $this->db->insert('payments', [
            'invoice_id' => $invoiceId,
            'amount_cents' => $amountCents,
            'status' => $status,
            'failure_reason' => $failureReason,
            'attempted_at' => $attemptedAt,
        ]);
    }

    public function isEmpty(): bool
    {
        return 0 === (int) $this->db->fetchOne('SELECT COUNT(*) FROM invoices');
    }
}
