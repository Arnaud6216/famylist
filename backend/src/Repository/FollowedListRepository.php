<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\FollowedList;
use App\Entity\GiftList;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FollowedList>
 */
class FollowedListRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FollowedList::class);
    }

    public function findOneByUserAndList(User $user, GiftList $list): ?FollowedList
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.user = :user')
            ->andWhere('f.list = :list')
            ->setParameter('user', $user)
            ->setParameter('list', $list)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return list<FollowedList>
     */
    public function findByUser(User $user): array
    {
        /** @var list<FollowedList> $result */
        $result = $this->createQueryBuilder('f')
            ->andWhere('f.user = :user')
            ->setParameter('user', $user)
            ->orderBy('f.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $result;
    }
}
