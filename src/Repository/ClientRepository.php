<?php

namespace App\Repository;

use App\Entity\Client;
use App\Entity\Company;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Client>
 */
class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    /**
     * @return Paginator<Client>
     */
    public function findByCompanyAndSearch(Company $company, string $search = '', int $page = 1, int $pageSize = 20): Paginator
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.company = :company')
            ->setParameter('company', $company)
            ->orderBy('c.fullName', 'ASC')
            ->setFirstResult((max(1, $page) - 1) * $pageSize)
            ->setMaxResults($pageSize);

        if ('' !== $search) {
            $qb
                ->andWhere('LOWER(c.fullName) LIKE LOWER(:search)')
                ->setParameter('search', '%'.$search.'%');
        }

        return new Paginator($qb->getQuery());
    }
}
