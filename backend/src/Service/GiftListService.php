<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\GiftListDTO;
use App\Entity\GiftList;
use App\Entity\User;
use App\Repository\GiftListRepository;
use Doctrine\ORM\EntityManagerInterface;

class GiftListService
{
    public function __construct(
        private readonly GiftListRepository $giftListRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Récupère les listes de souhaits d'un membre connecté.
     *
     * @return list<GiftList>
     */
    public function getUserLists(User $user): array
    {
        return $this->giftListRepository->findByUserOrderedByCreatedAtDesc($user);
    }

    /**
     * Crée une nouvelle liste rattachée au propriétaire authentifié.
     */
    public function create(User $owner, GiftListDTO $dto): GiftList
    {
        $giftList = new GiftList();
        $giftList->setTitle(trim((string) $dto->title));
        $giftList->setDescription($this->normalizeDescription($dto->description));
        $giftList->setUser($owner);

        $this->entityManager->persist($giftList);
        $this->entityManager->flush();

        return $giftList;
    }

    /**
     * Met à jour le titre et/ou la description d'une liste existante.
     */
    public function update(GiftList $giftList, GiftListDTO $dto, bool $shouldUpdateDescription): GiftList
    {
        if (null !== $dto->title) {
            $giftList->setTitle(trim($dto->title));
        }

        if ($shouldUpdateDescription) {
            $giftList->setDescription($this->normalizeDescription($dto->description));
        }

        $this->entityManager->flush();

        return $giftList;
    }

    /**
     * Supprime définitivement une liste (les entités liées sont supprimées en cascade SQL).
     */
    public function delete(GiftList $giftList): void
    {
        $this->entityManager->remove($giftList);
        $this->entityManager->flush();
    }

    private function normalizeDescription(?string $description): ?string
    {
        if (null === $description) {
            return null;
        }

        $trimmed = trim($description);

        return '' === $trimmed ? null : $trimmed;
    }
}
