<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GiftList;
use App\Entity\ShareLink;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShareLink>
 */
class ShareLinkRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShareLink::class);
    }

    /**
     * Recherche le lien de partage déjà existant pour une liste donnée (relation 1:1 stricte).
     */
    public function findOneByList(GiftList $list): ?ShareLink
    {
        return $this->findOneBy(['list' => $list]);
    }

    /**
     * Résout un lien de partage à partir de son jeton d'accès public (RG-SHARE-03).
     */
    public function findOneByToken(string $token): ?ShareLink
    {
        return $this->findOneBy(['token' => $token]);
    }
}
