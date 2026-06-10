<?php

namespace App\Service;

use App\Entity\Customer;
use App\Entity\Reservation;
use App\Entity\Vehicle;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;

class ReservationCartService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationRepository $reservationRepository,
        private readonly ReservationService $reservationService,
    ) {
    }

    public function getPendingReservation(Customer $customer): ?Reservation
    {
        return $this->reservationRepository->findPendingForCustomer($customer);
    }

    public function createPendingReservation(Customer $customer, Vehicle $vehicle, \DateTimeInterface $selectedDate): Reservation
    {
        $reservation = new Reservation();
        $reservation->setStatus(ReservationStatus::PENDING);
        $reservation->setStartDate($selectedDate);
        $reservation->setEndDate(clone $selectedDate);
        $reservation->setTotalPrice(0);
        $reservation->setReservationDate(new \DateTime());
        $reservation->setCustomer($customer);
        $reservation->setDeleted(false);
        $reservation->addVehicle($vehicle);
        $this->reservationService->assertVehiclesAvailable($reservation);
        $this->reservationService->refreshTotalPrice($reservation);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        return $reservation;
    }

    public function addVehicle(Customer $customer, Vehicle $vehicle): Reservation
    {
        $reservation = $this->getPendingReservation($customer);

        if (!$reservation) {
            $reservation = new Reservation();
            $reservation->setStatus(ReservationStatus::PENDING);
            $reservation->setStartDate(new \DateTime());
            $reservation->setEndDate(new \DateTime());
            $reservation->setReservationDate(new \DateTime());
            $reservation->setTotalPrice(0);
            $reservation->setCustomer($customer);
            $reservation->setDeleted(false);
        }

        $reservation->addVehicle($vehicle);
        $this->reservationService->assertVehiclesAvailable($reservation);
        $this->reservationService->refreshTotalPrice($reservation);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        return $reservation;
    }

    public function removeVehicle(Reservation $reservation, Vehicle $vehicle): void
    {
        $reservation->removeVehicle($vehicle);
        $this->reservationService->refreshTotalPrice($reservation);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();
    }

    public function calculateTotalPrice(Reservation $reservation): int
    {
        return $this->reservationService->calculateTotalPrice($reservation);
    }
}
