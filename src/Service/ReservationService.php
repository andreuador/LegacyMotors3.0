<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Entity\Vehicle;
use App\Repository\ReservationRepository;

class ReservationService
{
    public function __construct(
        private readonly ReservationRepository $reservationRepository,
    ) {
    }

    public function assertValidDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): void
    {
        if ($startDate > $endDate) {
            throw new \InvalidArgumentException('La fecha de inicio no puede ser posterior a la fecha de fin.');
        }
    }

    public function calculateDays(\DateTimeInterface $startDate, \DateTimeInterface $endDate): int
    {
        $this->assertValidDateRange($startDate, $endDate);

        return $startDate->diff($endDate)->days + 1;
    }

    public function calculateTotalPrice(Reservation $reservation): int
    {
        $startDate = $reservation->getStartDate();
        $endDate = $reservation->getEndDate();

        if (!$startDate || !$endDate) {
            return 0;
        }

        $days = $this->calculateDays($startDate, $endDate);
        $totalPrice = 0;

        foreach ($reservation->getVehicles() as $vehicle) {
            $totalPrice += $vehicle->getPricePerDay() * $days;
        }

        return $totalPrice;
    }

    public function refreshTotalPrice(Reservation $reservation): void
    {
        $reservation->setTotalPrice($this->calculateTotalPrice($reservation));
    }

    public function assertVehiclesAvailable(Reservation $reservation): void
    {
        $startDate = $reservation->getStartDate();
        $endDate = $reservation->getEndDate();

        if (!$startDate || !$endDate) {
            throw new \InvalidArgumentException('La reserva necesita fecha de inicio y fecha de fin.');
        }

        $this->assertValidDateRange($startDate, $endDate);

        foreach ($reservation->getVehicles() as $vehicle) {
            if (!$this->isVehicleAvailable($vehicle, $startDate, $endDate, $reservation)) {
                throw new \DomainException(sprintf('El vehiculo %s ya esta reservado en esas fechas.', $vehicle->getPlate()));
            }
        }
    }

    public function isVehicleAvailable(
        Vehicle $vehicle,
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate,
        ?Reservation $ignoredReservation = null,
    ): bool {
        $this->assertValidDateRange($startDate, $endDate);

        return $this->reservationRepository->countOverlappingReservationsForVehicle(
            $vehicle,
            $startDate,
            $endDate,
            $ignoredReservation,
        ) === 0;
    }
}
