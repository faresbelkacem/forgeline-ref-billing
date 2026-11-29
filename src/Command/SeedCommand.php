<?php

namespace App\Command;

use App\Repository\InvoiceRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:seed', description: 'Insert demo invoices and payments, or add a missing note to the example invoices.')]
final class SeedCommand extends Command
{
    private const EXAMPLE_NOTE = 'Thank you for your business. Payment is due within 30 days.';

    public function __construct(private readonly InvoiceRepository $invoices)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->invoices->isEmpty()) {
            $this->invoices->addNoteIfMissing('INV-1001', self::EXAMPLE_NOTE);
            $output->writeln('Already seeded.');

            return Command::SUCCESS;
        }

        $a = $this->invoices->addInvoice('INV-1001', 'acme', 12000, 'EUR', '2026-09-01', self::EXAMPLE_NOTE);
        $this->invoices->addPayment($a, 12000, 'succeeded', null, '2026-09-02 10:00:00');
        $b = $this->invoices->addInvoice('INV-1002', 'acme', 8500, 'EUR', '2026-10-01');
        $this->invoices->addPayment($b, 8500, 'failed', 'Card declined', '2026-10-02 09:15:00');
        $this->invoices->addPayment($b, 8500, 'succeeded', null, '2026-10-03 11:30:00');
        $c = $this->invoices->addInvoice('INV-1003', 'acme', 4200, 'EUR', '2026-11-01');
        $this->invoices->addPayment($c, 4200, 'failed', 'Insufficient funds', '2026-11-02 08:00:00');

        $output->writeln('Seeded.');

        return Command::SUCCESS;
    }
}
