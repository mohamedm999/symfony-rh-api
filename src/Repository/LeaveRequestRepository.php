<?php

namespace App\Repository;

use App\Entity\Employee;
use App\Entity\LeaveRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class LeaveRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LeaveRequest::class);
    }

    public function findFiltered(array $filters): array
    {
        $qb = $this->createQueryBuilder('lr')
            ->leftJoin('lr.employee', 'e')
            ->addSelect('e')
            ->orderBy('lr.createdAt', 'DESC');

        if (!empty($filters['status'])) {
            $qb->andWhere('lr.status = :status')->setParameter('status', $filters['status']);
        }
        if (!empty($filters['type'])) {
            $qb->andWhere('lr.type = :type')->setParameter('type', $filters['type']);
        }
        if (!empty($filters['employeeId'])) {
            $qb->andWhere('e.id = :empId')->setParameter('empId', $filters['employeeId']);
        }

        return $qb->getQuery()->getResult();
    }

    public function hasOverlap(Employee $employee, \DateTimeInterface $start, \DateTimeInterface $end, ?int $excludeId = null): bool
    {
        $qb = $this->createQueryBuilder('lr')
            ->select('COUNT(lr.id)')
            ->where('lr.employee = :emp')
            ->andWhere('lr.status != :rejected')
            ->andWhere('lr.startDate <= :end AND lr.endDate >= :start')
            ->setParameter('emp', $employee)
            ->setParameter('rejected', LeaveRequest::STATUS_REJECTED)
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        if ($excludeId) {
            $qb->andWhere('lr.id != :excludeId')->setParameter('excludeId', $excludeId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
