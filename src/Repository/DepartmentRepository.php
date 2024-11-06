<?php

namespace App\Repository;

use App\Entity\Department;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DepartmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Department::class);
    }

    public function findBySearch(string $search): array
    {
        return $this->createQueryBuilder('d')
            ->where('d.name LIKE :search OR d.description LIKE :search OR d.location LIKE :search')
            ->setParameter('search', '%' . $search . '%')
            ->orderBy('d.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
