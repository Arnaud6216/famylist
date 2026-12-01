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
     * Retourne toutes les listes appartenant à un utilisateur, de la plus récente à la plus ancienne.
     *
     * @return list<GiftList>
     */
    public function findByUserOrderedByCreatedAtDesc(User $user): array
    {
        /** @var list<GiftList> $lists */
        $lists = $this->createQueryBuilder('l')
            ->andWhere('l.user = :user')
            ->setParameter('user', $user)
            ->orderBy('l.createdAt', 'DESC')
            ->addOrderBy('l.id', 'DESC')
            ->getQuery()
            ->getResult();

        return $lists;
    }
}
