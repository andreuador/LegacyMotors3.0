<?php

namespace App\Tests\Unit;

use App\Entity\Reservation;
use App\Entity\Vehicle;
use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use PHPUnit\Framework\TestCase;

class ReservationServiceTest extends TestCase
{
    public function testCalculatesTotalPriceForInclusiveDateRange(): void
    {
        $service = new ReservationService($this->createReservationRepository(0));
        $reservation = new Reservation();
        $reservation->setStartDate(new \DateTimeImmutable('2026-06-10'));
        $reservation->setEndDate(new \DateTimeImmutable('2026-06-12'));
        $reservation->addVehicle($this->createVehicle(100));
        $reservation->addVehicle($this->createVehicle(50));

        self::assertSame(450, $service->calculateTotalPrice($reservation));
    }

    public function testRejectsInvalidDateRange(): void
    {
        $service = new ReservationService($this->createReservationRepository(0));

        $this->expectException(\InvalidArgumentException::class);

        $service->calculateDays(
            new \DateTimeImmutable('2026-06-12'),
            new \DateTimeImmutable('2026-06-10'),
        );
    }

    public function testVehicleIsUnavailableWhenOverlappingReservationExists(): void
    {
        $service = new ReservationService($this->createReservationRepository(1));

        self::assertFalse($service->isVehicleAvailable(
            $this->createVehicle(100),
            new \DateTimeImmutable('2026-06-10'),
            new \DateTimeImmutable('2026-06-10'),
        ));
    }

    private function createReservationRepository(int $overlappingReservations): ReservationRepository
    {
        $repository = $this->createMock(ReservationRepository::class);
        $repository
            ->method('countOverlappingReservationsForVehicle')
            ->willReturn($overlappingReservations);

        return $repository;
    }

    private function createVehicle(int $pricePerDay): Vehicle
    {
        $vehicle = new Vehicle();
        $vehicle->setPlate(substr('TEST' . $pricePerDay, 0, 7));
        $vehicle->setPricePerDay($pricePerDay);

        return $vehicle;
    }
}
