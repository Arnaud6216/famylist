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

    /**
     * Réserve un souhait de façon atomique si et seulement s'il n'est pas déjà réservé
     * (RG-RESERV-02/03). L'UPDATE bulk DQL opère directement en base, hors du suivi des
     * modifications de l'EntityManager : deux requêtes concurrentes sur le même souhait ne
     * peuvent jamais toutes les deux réussir, la clause WHERE condition l'atomicité.
     *
     * @return bool true si ce souhait vient d'être réservé par $reserverId, false s'il
     *              l'était déjà (par cet utilisateur ou un autre) avant l'appel
     */
    public function reserveIfAvailable(int $wishId, int $reserverId): bool
    {
        $affectedRows = $this->getEntityManager()->createQuery(
            'UPDATE App\Entity\Wish w
             SET w.reservedBy = :reserverId, w.reservedAt = :now
             WHERE w.id = :wishId AND w.reservedBy IS NULL'
        )
            ->setParameter('reserverId', $reserverId)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('wishId', $wishId)
            ->execute();

        return $affectedRows > 0;
    }

    /**
     * Annule la réservation d'un souhait de façon atomique, si et seulement si elle appartient
     * encore à $userId (RG-CANCEL-01/02). Même principe que reserveIfAvailable() : la clause
     * WHERE garantit qu'un tiers ne peut jamais annuler la réservation d'un autre par une course.
     *
     * @return bool true si la réservation de $userId vient d'être annulée, false si ce souhait
     *              n'était plus réservé par lui entre-temps
     */
    public function cancelReservationIfReservedBy(int $wishId, int $userId): bool
    {
        $affectedRows = $this->getEntityManager()->createQuery(
            'UPDATE App\Entity\Wish w
             SET w.reservedBy = NULL, w.reservedAt = NULL
             WHERE w.id = :wishId AND w.reservedBy = :userId'
        )
            ->setParameter('userId', $userId)
            ->setParameter('wishId', $wishId)
            ->execute();

        return $affectedRows > 0;
    }
}
