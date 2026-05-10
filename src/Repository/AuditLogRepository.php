<?php

namespace App\Repository;

use App\Entity\AuditLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditLog>
 */
class AuditLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditLog::class);
    }

    //    /**
    //     * @return AuditLog[] Returns an array of AuditLog objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('a.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    public function findMovementReport(\DateTimeInterface $start, \DateTimeInterface $end, ?\App\Entity\Product $product = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->andWhere('a.date >= :start')
            ->andWhere('a.date <= :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('a.date', 'DESC');

        if ($product) {
            $qb->andWhere('a.product = :product')
               ->setParameter('product', $product);
        }

        return $qb->getQuery()->getResult();
    }
}
