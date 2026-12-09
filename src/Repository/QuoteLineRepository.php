<?php

namespace App\Repository;

use App\Entity\Measurement;
use App\Entity\QuoteLine;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<QuoteLine>
 */
class QuoteLineRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, QuoteLine::class);
    }

    /**
     * @param iterable<Measurement> $measurements
     */
    public function hasAnyForMeasurements(iterable $measurements): bool
    {
        $measurements = is_array($measurements) ? $measurements : iterator_to_array($measurements, false);
        if ([] === $measurements) {
            return false;
        }

        return 0 < (int) $this->createQueryBuilder('quoteLine')
            ->select('COUNT(quoteLine.id)')
            ->andWhere('quoteLine.measurement IN (:measurements)')
            ->setParameter('measurements', $measurements)
            ->getQuery()
            ->getSingleScalarResult();
    }

    //    /**
    //     * @return QuoteLine[] Returns an array of QuoteLine objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('q')
    //            ->andWhere('q.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('q.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?QuoteLine
    //    {
    //        return $this->createQueryBuilder('q')
    //            ->andWhere('q.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
