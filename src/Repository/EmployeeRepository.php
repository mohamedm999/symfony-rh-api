<?php

namespace App\Repository;

use App\Entity\Employee;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class EmployeeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Employee::class);
    }

    public function findFiltered(array $filters, int $page, int $limit, string $sortBy, string $sortDir): array
    {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.department', 'd')
            ->addSelect('d');

        if (!empty($filters['search'])) {
            $qb->andWhere('e.firstName LIKE :search OR e.lastName LIKE :search OR e.email LIKE :search OR e.position LIKE :search')
               ->setParameter('search', '%' . $filters['search'] . '%');
        }

        if (!empty($filters['department'])) {
            $qb->andWhere('d.id = :dept')->setParameter('dept', $filters['department']);
        }

        if (!empty($filters['status'])) {
            $qb->andWhere('e.status = :status')->setParameter('status', $filters['status']);
        }

        if (!empty($filters['contractType'])) {
            $qb->andWhere('e.contractType = :contract')->setParameter('contract', $filters['contractType']);
        }

        $countQb = clone $qb;
        $total = (int) $countQb->select('COUNT(e.id)')->getQuery()->getSingleScalarResult();

        $allowed = ['firstName', 'lastName', 'email', 'position', 'hireDate', 'salary', 'status'];
        if (!in_array($sortBy, $allowed)) $sortBy = 'lastName';

        $employees = $qb
            ->select('e', 'd')
            ->orderBy("e.$sortBy", $sortDir)
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [$employees, $total];
    }

    public function getStats(): array
    {
        $total = $this->count([]);

        $byStatus = $this->createQueryBuilder('e')
            ->select('e.status, COUNT(e.id) as count')
            ->groupBy('e.status')
            ->getQuery()->getArrayResult();

        $byContract = $this->createQueryBuilder('e')
            ->select('e.contractType, COUNT(e.id) as count')
            ->groupBy('e.contractType')
            ->getQuery()->getArrayResult();

        $byDept = $this->createQueryBuilder('e')
            ->select('d.name, COUNT(e.id) as count')
            ->leftJoin('e.department', 'd')
            ->groupBy('d.name')
            ->getQuery()->getArrayResult();

        $avgSalary = $this->createQueryBuilder('e')
            ->select('AVG(e.salary)')
            ->where('e.salary IS NOT NULL')
            ->getQuery()->getSingleScalarResult();

        return [
            'total'           => $total,
            'byStatus'        => $byStatus,
            'byContractType'  => $byContract,
            'byDepartment'    => $byDept,
            'averageSalary'   => $avgSalary ? round((float)$avgSalary, 2) : null,
        ];
    }
}
