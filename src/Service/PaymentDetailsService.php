<?php

namespace App\Service;

use App\Entity\Customer;
use App\Entity\PaymentDetails;
use Doctrine\ORM\EntityManagerInterface;

class PaymentDetailsService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function saveForCustomer(PaymentDetails $paymentDetails, Customer $customer): void
    {
        if ($paymentDetails->getCardNumber()) {
            $paymentDetails->updateCardLastFourFromNumber($paymentDetails->getCardNumber());
            $paymentDetails->setCardNumber(null);
        }

        $paymentDetails->setCustomer($customer);

        $this->entityManager->persist($paymentDetails);
        $this->entityManager->flush();
    }

    public function createSnapshotForCustomer(Customer $customer): ?PaymentDetails
    {
        $existingPaymentDetails = $customer->getPaymentDetails()->first();

        if (!$existingPaymentDetails instanceof PaymentDetails || !$existingPaymentDetails->getPaymentMethod()) {
            return null;
        }

        $paymentDetails = new PaymentDetails();
        $paymentDetails->setCustomer($customer);
        $paymentDetails->setPaymentMethod($existingPaymentDetails->getPaymentMethod());
        $paymentDetails->setExpiryDate($existingPaymentDetails->getExpiryDate());
        $paymentDetails->setCardLastFour($existingPaymentDetails->getCardLastFour());

        return $paymentDetails;
    }
}
