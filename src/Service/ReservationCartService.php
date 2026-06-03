<?php

namespace App\Service;

use App\Entity\Customer;
use App\Entity\Reservation;
use App\Entity\Vehicle;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;

class ReservationCartService
{
    private const PENDING_STATUS = 'Pendiente';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationRepository $reservationRepository,
    ) {
    }

    public function getPendingReservation(Customer $customer): ?Reservation
    {
        return $this->reservationRepository->findOneBy([
            'status' => self::PENDING_STATUS,
            'customer' => $customer,
        ]);
    }

    public function createPendingReservation(Customer $customer, Vehicle $vehicle, \DateTimeInterface $selectedDate): Reservation
    {
        $reservation = new Reservation();
        $reservation->setStatus(self::PENDING_STATUS);
        $reservation->setStartDate($selectedDate);
        $reservation->setEndDate(clone $selectedDate);
        $reservation->setTotalPrice($vehicle->getPricePerDay());
        $reservation->setReservationDate(new \DateTime());
        $reservation->setCustomer($customer);
        $reservation->setDeleted(false);
        $reservation->addVehicle($vehicle);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        return $reservation;
    }

    public function addVehicle(Customer $customer, Vehicle $vehicle): Reservation
    {
        $reservation = $this->getPendingReservation($customer);

        if (!$reservation) {
            $reservation = new Reservation();
            $reservation->setStatus(self::PENDING_STATUS);
            $reservation->setStartDate(new \DateTime());
            $reservation->setEndDate(new \DateTime());
            $reservation->setReservationDate(new \DateTime());
            $reservation->setTotalPrice(0);
            $reservation->setCustomer($customer);
            $reservation->setDeleted(false);
        }

        $reservation->addVehicle($vehicle);
        $reservation->setTotalPrice($this->calculateTotalPrice($reservation));

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        return $reservation;
    }

    public function removeVehicle(Reservation $reservation, Vehicle $vehicle): void
    {
        $reservation->removeVehicle($vehicle);
        $reservation->setTotalPrice($this->calculateTotalPrice($reservation));

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();
    }

    public function calculateTotalPrice(Reservation $reservation): int
    {
        $totalPrice = 0;

        foreach ($reservation->getVehicles() as $vehicle) {
            $totalPrice += $vehicle->getPricePerDay();
        }

        return $totalPrice;
    }
}
