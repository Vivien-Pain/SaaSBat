<?php

namespace App\Repository;

use App\Entity\Material;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Material>
 */
class MaterialRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Material::class);
    }

    /**
     * @return Paginator<Material>
     */
    public function findByUserAndSearch(User $user, string $search = '', int $page = 1, int $pageSize = 20): Paginator
    {
        $qb = $this->createQueryBuilder('m')
            ->andWhere('m.user = :user')
            ->setParameter('user', $user)
            ->orderBy('m.name', 'ASC')
            ->setFirstResult((max(1, $page) - 1) * $pageSize)
            ->setMaxResults($pageSize);

        if ('' !== $search) {
            $qb
                ->andWhere('LOWER(m.name) LIKE LOWER(:search)')
                ->setParameter('search', '%'.$search.'%');
        }

        return new Paginator($qb->getQuery());
    }
}
