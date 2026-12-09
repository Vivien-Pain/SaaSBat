<?php

namespace App\Repository;

use App\Entity\Company;
use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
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
     * @return Paginator<Project>
     */
    public function findByCompanyAndFilters(
        Company $company,
        string $status = 'active',
        string $search = '',
        int $page = 1,
        int $pageSize = 20,
    ): Paginator {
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

        $qb
            ->orderBy('p.id', 'DESC')
            ->setFirstResult((max(1, $page) - 1) * $pageSize)
            ->setMaxResults($pageSize);

        return new Paginator($qb->getQuery());
    }
}
