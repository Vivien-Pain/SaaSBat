<?php

namespace App\Repository;

use App\Entity\Company;
use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * @return Project[]
     */
    public function findByCompanyAndFilters(Company $company, string $status = 'active', string $search = ''): array
    {
        $qb = $this->createQueryBuilder('p')
            ->join('p.client', 'c')
            ->andWhere('c.company = :company')
            ->setParameter('company', $company);

        if ('active' === $status) {
            $qb
                ->andWhere('p.status != :completedStatus')
                ->setParameter('completedStatus', 'completed');
        } elseif ('all' !== $status) {
            $qb
                ->andWhere('p.status = :status')
                ->setParameter('status', $status);
        }

        if ('' !== $search) {
            $qb
                ->andWhere('LOWER(p.name) LIKE LOWER(:search) OR LOWER(c.fullName) LIKE LOWER(:search)')
                ->setParameter('search', '%'.$search.'%');
        }

        return $qb
            ->orderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
