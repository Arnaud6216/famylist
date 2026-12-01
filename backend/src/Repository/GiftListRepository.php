<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GiftList;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GiftList>
 */
class GiftListRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GiftList::class);
    }

    /**
     * Retourne une page des listes appartenant à un utilisateur, de la plus récente à la plus ancienne.
     *
     * @return list<GiftList>
     */
    public function findPaginatedByUser(User $user, int $page, int $limit): array
    {
        $offset = ($page - 1) * $limit;

        /** @var list<GiftList> $lists */
        $lists = $this->createQueryBuilder('l')
            ->andWhere('l.user = :user')
            ->setParameter('user', $user)
            ->orderBy('l.createdAt', 'DESC')
            ->addOrderBy('l.id', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $lists;
    }

    /**
     * Compte le nombre total de listes appartenant à un utilisateur.
     */
    public function countByUser(User $user): int
    {
        return $this->count(['user' => $user]);
    }
}
