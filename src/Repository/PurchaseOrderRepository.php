<?php

namespace App\Repository;

use App\Entity\PurchaseOrder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PurchaseOrder>
 */
class PurchaseOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PurchaseOrder::class);
    }

    //    /**
    //     * @return PurchaseOrder[] Returns an array of PurchaseOrder objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    public function findSupplierPerformance(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('p')
            ->select('s.username as supplierName, COUNT(p.id) as orderCount, SUM(p.totalCost) as totalSpent')
            ->join('p.supplier', 's')
            ->andWhere('p.dateCreated >= :start')
            ->andWhere('p.dateCreated <= :end')
            ->andWhere('p.status = :status')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('status', PurchaseOrder::STATUS_COMPLETED)
            ->groupBy('s.id')
            ->getQuery()
            ->getResult();
    }

    public function findMonthlyConsumption(\DateTimeInterface $start, \DateTimeInterface $end, ?\App\Entity\Product $product = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->select('pr.name as productName, SUBSTRING(p.dateCreated, 1, 7) as month, SUM(po.quantity) as totalQuantity, SUM(po.quantity * po.unitPrice) as totalSpent')
            ->join('p.productOrders', 'po')
            ->join('po.product', 'pr')
            ->andWhere('p.dateCreated >= :start')
            ->andWhere('p.dateCreated <= :end')
            ->andWhere('p.status = :status')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('status', PurchaseOrder::STATUS_COMPLETED)
            ->groupBy('month, pr.id')
            ->orderBy('month', 'DESC');

        if ($product) {
            $qb->andWhere('pr.id = :productId')
               ->setParameter('productId', $product->getId());
        }

        return $qb->getQuery()->getResult();
    }
}
