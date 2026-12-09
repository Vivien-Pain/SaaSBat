<?php

namespace App\Repository;

use App\Entity\Kit;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
     * @return Kit[]
     */
    public function findByUserAndSearch(User $user, string $search = ''): array
    {
        $qb = $this->createQueryBuilder('k')
            ->leftJoin('k.kitMaterials', 'km')
            ->leftJoin('km.material', 'm')
            ->addSelect('km', 'm')
            ->distinct()
            ->andWhere('k.user = :user')
            ->setParameter('user', $user)
            ->orderBy('k.name', 'ASC');

        if ('' !== $search) {
            $qb
                ->andWhere('(LOWER(k.name) LIKE LOWER(:search) OR (m.user = :user AND LOWER(m.name) LIKE LOWER(:search)))')
                ->setParameter('search', '%'.$search.'%');
        }

        return $qb->getQuery()->getResult();
    }
}
