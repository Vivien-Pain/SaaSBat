<?php

namespace App\Repository;

use App\Entity\Kit;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Kit>
 */
class KitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Kit::class);
    }

    /**
     * @return Paginator<Kit>
     */
    public function findByUserAndSearch(User $user, string $search = '', int $page = 1, int $pageSize = 20): Paginator
    {
        $qb = $this->createQueryBuilder('k')
            ->leftJoin('k.kitMaterials', 'km')
            ->leftJoin('km.material', 'm')
            ->addSelect('km', 'm')
            ->distinct()
            ->andWhere('k.user = :user')
            ->setParameter('user', $user)
            ->orderBy('k.name', 'ASC')
            ->setFirstResult((max(1, $page) - 1) * $pageSize)
            ->setMaxResults($pageSize);

        if ('' !== $search) {
            $qb
                ->andWhere('(LOWER(k.name) LIKE LOWER(:search) OR (m.user = :user AND LOWER(m.name) LIKE LOWER(:search)))')
                ->setParameter('search', '%'.$search.'%');
        }

        return new Paginator($qb->getQuery(), true);
    }
}
