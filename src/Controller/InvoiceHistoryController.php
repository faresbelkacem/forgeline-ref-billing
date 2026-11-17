<?php

namespace App\Controller;

use App\Repository\InvoiceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InvoiceHistoryController extends AbstractController
{
    public function __construct(private readonly InvoiceRepository $invoices)
    {
    }

    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(): Response
    {
        return $this->redirectToRoute('invoice_history', ['customer' => 'acme']);
    }

    #[Route('/customers/{customer}/invoices', name: 'invoice_history', methods: ['GET'], requirements: ['customer' => '[a-z0-9_-]+'])]
    public function history(string $customer): Response
    {
        return $this->render('history.html.twig', [
            'customer' => $customer,
            'invoices' => $this->invoices->historyFor($customer),
        ]);
    }
}
