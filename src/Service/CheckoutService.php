<?php

namespace App\Service;

use App\Entity\Customer;
use App\Entity\Invoice;
use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use App\Repository\InvoiceRepository;
use Doctrine\ORM\EntityManagerInterface;

class CheckoutService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly PaymentDetailsService $paymentDetailsService,
        private readonly ReservationService $reservationService,
    ) {
    }

    public function checkout(Customer $customer, Reservation $pendingReservation): ?Invoice
    {
        $this->reservationService->assertVehiclesAvailable($pendingReservation);
        $this->reservationService->refreshTotalPrice($pendingReservation);

        $paymentDetails = $this->paymentDetailsService->createSnapshotForCustomer($customer);

        if (!$paymentDetails) {
            return null;
        }

        $invoice = new Invoice();
        $invoice->setNumber((string) $this->getNextInvoiceNumber());
        $invoice->setPrice($pendingReservation->getTotalPrice());
        $invoice->setDate(new \DateTime());
        $invoice->setDeleted(false);
        $invoice->setCustomer($customer);
        $invoice->addReservation($pendingReservation);

        $pendingReservation->setStatus(ReservationStatus::COMPLETED);
        $pendingReservation->setPaymentDetails($paymentDetails);

        $this->entityManager->persist($paymentDetails);
        $this->entityManager->persist($pendingReservation);
        $this->entityManager->persist($invoice);
        $this->entityManager->flush();

        return $invoice;
    }

    private function getNextInvoiceNumber(): int
    {
        $lastInvoice = $this->invoiceRepository->findOneBy([], ['id' => 'DESC']);

        return $lastInvoice ? ((int) $lastInvoice->getNumber()) + 1 : 6;
    }
}
