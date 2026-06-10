<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Customer;
use App\Entity\Vehicle;
use App\Enum\ReservationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    public function findAllActive(): array {
        return $this->createQueryBuilder('r')
            ->where('r.isDeleted IS NULL OR r.isDeleted = 0')
            ->orderBy('r.totalPrice', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByTextQuery(string $value): Query {
        return $this->createQueryBuilder('r')
            ->join('r.customer', 'c')
            ->where('r.isDeleted IS NULL OR r.isDeleted = 0')
            ->andWhere('c.name LIKE :val')
            ->setParameter('val', '%'.$value.'%')
            ->orderBy('r.startDate', 'DESC')
            ->getQuery();
    }

    public function findPendingForCustomer(Customer $customer): ?Reservation
    {
        return $this->createQueryBuilder('r')
            ->where('r.customer = :customer')
            ->andWhere('r.status = :status')
            ->andWhere('r.isDeleted IS NULL OR r.isDeleted = 0')
            ->setParameter('customer', $customer)
            ->setParameter('status', ReservationStatus::PENDING)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countOverlappingReservationsForVehicle(
        Vehicle $vehicle,
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate,
        ?Reservation $ignoredReservation = null,
    ): int {
        $queryBuilder = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->join('r.vehicles', 'v')
            ->where('v = :vehicle')
            ->andWhere('r.status IN (:activeStatuses)')
            ->andWhere('r.isDeleted IS NULL OR r.isDeleted = 0')
            ->andWhere('r.startDate <= :endDate')
            ->andWhere('r.endDate >= :startDate')
            ->setParameter('vehicle', $vehicle)
            ->setParameter('activeStatuses', ReservationStatus::ACTIVE_STATUSES)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate);

        if ($ignoredReservation?->getId()) {
            $queryBuilder
                ->andWhere('r.id != :ignoredReservationId')
                ->setParameter('ignoredReservationId', $ignoredReservation->getId());
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    //    /**
    //     * @return Reservation[] Returns an array of Reservation objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('r.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Reservation
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
