<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\GiftList;
use App\Entity\ShareLink;
use App\Repository\ShareLinkRepository;
use Doctrine\ORM\EntityManagerInterface;

class ShareLinkService
{
    public function __construct(
        private readonly ShareLinkRepository $shareLinkRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ShareTokenGenerator $shareTokenGenerator,
    ) {
    }

    /**
     * Retourne le lien de partage existant d'une liste, ou en crée un nouveau si absent (RG-SHARE-02 : 1:1 strict).
     */
    public function getOrCreateForList(GiftList $giftList): ShareLink
    {
        $existing = $this->shareLinkRepository->findOneByList($giftList);
        if (null !== $existing) {
            return $existing;
        }

        $shareLink = new ShareLink();
        $shareLink->setToken($this->shareTokenGenerator->generate());
        $shareLink->setList($giftList);

        $this->entityManager->persist($shareLink);
        $this->entityManager->flush();

        return $shareLink;
    }
}
