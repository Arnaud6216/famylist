<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\FollowedList;
use App\Entity\GiftList;
use App\Entity\User;
use App\Exception\CannotFollowOwnListException;
use App\Repository\FollowedListRepository;
use App\Repository\ShareLinkRepository;
use App\Repository\WishRepository;
use Doctrine\ORM\EntityManagerInterface;

class FollowedListService
{
    public function __construct(
        private readonly FollowedListRepository $followedListRepository,
        private readonly ShareLinkRepository $shareLinkRepository,
        private readonly WishRepository $wishRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Fait suivre $list par $user (RG-FOLLOW-01/02). Idempotent : si $user suit déjà $list,
     * retourne l'entrée existante sans créer de doublon ni lever d'erreur.
     *
     * @return array<string, mixed>
     *
     * @throws CannotFollowOwnListException
     */
    public function follow(User $user, GiftList $list): array
    {
        if ($list->getUser()?->getId() === $user->getId()) {
            throw new CannotFollowOwnListException('Vous ne pouvez pas suivre votre propre liste.');
        }

        $followedList = $this->followedListRepository->findOneByUserAndList($user, $list);
        if (null === $followedList) {
            $followedList = new FollowedList($user, $list);
            $this->entityManager->persist($followedList);
            $this->entityManager->flush();
        }

        return $this->buildView($followedList);
    }

    /**
     * Cesse de faire suivre $list par $user (RG-FOLLOW-03), sans impact sur la liste ni les
     * réservations en cours. Retourne false si $user ne suivait déjà plus cette liste.
     */
    public function unfollow(User $user, GiftList $list): bool
    {
        $followedList = $this->followedListRepository->findOneByUserAndList($user, $list);
        if (null === $followedList) {
            return false;
        }

        $this->entityManager->remove($followedList);
        $this->entityManager->flush();

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getFollowedListsForUser(User $user): array
    {
        return array_map(
            fn (FollowedList $followedList): array => $this->buildView($followedList),
            $this->followedListRepository->findByUser($user)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildView(FollowedList $followedList): array
    {
        $list = $followedList->getList();
        $shareLink = null !== $list ? $this->shareLinkRepository->findOneByList($list) : null;

        return [
            'listId' => $list?->getId(),
            'title' => $list?->getTitle(),
            'description' => $list?->getDescription(),
            'ownerLastName' => $list?->getUser()?->getLastName(),
            'wishCount' => null !== $list ? $this->wishRepository->countByList($list) : 0,
            'token' => $shareLink?->getToken(),
        ];
    }
}
