<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GiftList;
use App\Entity\Wish;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Wish>
 */
class WishRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Wish::class);
    }

    /**
     * Retourne une page des souhaits appartenant à une liste, du plus récent au plus ancien.
     *
     * @return list<Wish>
     */
    public function findPaginatedByList(GiftList $giftList, int $page, int $limit): array
    {
        $offset = ($page - 1) * $limit;

        /** @var list<Wish> $wishes */
        $wishes = $this->createQueryBuilder('w')
            ->andWhere('w.giftList = :giftList')
            ->setParameter('giftList', $giftList)
            ->orderBy('w.createdAt', 'DESC')
            ->addOrderBy('w.id', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $wishes;
    }

    /**
     * Compte le nombre total de souhaits rattachés à une liste.
     */
    public function countByList(GiftList $giftList): int
    {
        return $this->count(['giftList' => $giftList]);
    }
}
