<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\WishDTO;
use App\Entity\GiftList;
use App\Entity\User;
use App\Entity\Wish;
use App\Exception\WishNotFoundException;
use App\Repository\WishRepository;
use Doctrine\ORM\EntityManagerInterface;

class WishService
{
    public function __construct(
        private readonly WishRepository $wishRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly TextSanitizer $textSanitizer,
    ) {
    }

    /**
     * Récupère les souhaits paginés d'une liste avec métadonnées de pagination.
     *
     * @return array{
     *     wishes: list<Wish>,
     *     pagination: array{page: int, limit: int, total: int, totalPages: int}
     * }
     */
    public function getListWishes(GiftList $giftList, int $page = 1, int $limit = 20): array
    {
        $total = $this->wishRepository->countByList($giftList);
        $totalPages = max(1, (int) ceil($total / $limit));
        $wishes = $this->wishRepository->findPaginatedByList($giftList, $page, $limit);

        return [
            'wishes' => $wishes,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => $totalPages,
            ],
        ];
    }

    /**
     * Recherche un souhait par son identifiant ou lève une exception métier s'il est absent.
     *
     * @throws WishNotFoundException
     */
    public function findByIdOrFail(int $id): Wish
    {
        $wish = $this->wishRepository->find($id);
        if (!$wish) {
            throw new WishNotFoundException('Souhait introuvable.');
        }

        return $wish;
    }

    /**
     * Crée un nouveau souhait rattaché à la liste après sanitisation complète des entrées.
     */
    public function create(GiftList $giftList, WishDTO $dto): Wish
    {
        $dto->sanitizeWith($this->textSanitizer);

        $wish = new Wish();
        $wish->setGiftList($giftList);
        $wish->setTitle((string) $dto->title);
        $wish->setComment($dto->comment);
        $wish->setPrice($this->normalizePrice($dto->price));
        $wish->setWebsiteUrl($dto->websiteUrl);
        $wish->setPictureUrl($dto->pictureUrl);

        $this->entityManager->persist($wish);
        $this->entityManager->flush();

        return $wish;
    }

    /**
     * Met à jour les champs d'un souhait existant après sanitisation.
     */
    public function update(Wish $wish, WishDTO $dto, bool $isPartial = false): Wish
    {
        $dto->sanitizeWith($this->textSanitizer);

        if (null !== $dto->title) {
            $wish->setTitle($dto->title);
        }

        if (!$isPartial || $dto->hasProvidedField('comment')) {
            $wish->setComment($dto->comment);
        }

        if (!$isPartial || $dto->hasProvidedField('price')) {
            $wish->setPrice($this->normalizePrice($dto->price));
        }

        if (!$isPartial || $dto->hasProvidedField('websiteUrl')) {
            $wish->setWebsiteUrl($dto->websiteUrl);
        }

        if (!$isPartial || $dto->hasProvidedField('pictureUrl')) {
            $wish->setPictureUrl($dto->pictureUrl);
        }

        $this->entityManager->flush();

        return $wish;
    }

    /**
     * Supprime définitivement un souhait.
     */
    public function delete(Wish $wish): void
    {
        $this->entityManager->remove($wish);
        $this->entityManager->flush();
    }

    /**
     * Réserve un souhait pour le compte de $user (RG-RESERV-01/02/03). Retourne false si le
     * souhait a été réservé par quelqu'un (y compris $user) entre le chargement de l'entité
     * par l'appelant et cet appel : au contrôleur de distinguer ce cas (409) d'un succès.
     */
    public function reserve(Wish $wish, User $user): bool
    {
        $wishId = $wish->getId();
        if (null === $wishId) {
            return false;
        }

        $reserved = $this->wishRepository->reserveIfAvailable($wishId, (int) $user->getId());
        if ($reserved) {
            // L'UPDATE bulk ci-dessus contourne le suivi des modifications de l'EntityManager :
            // $wish en mémoire ne reflète pas encore reservedAt/reservedBy sans ce refresh().
            $this->entityManager->refresh($wish);
        }

        return $reserved;
    }

    /**
     * Annule la réservation de $user sur $wish (RG-CANCEL-01/02). Retourne false si ce souhait
     * n'était déjà plus réservé par lui entre le chargement de l'entité par l'appelant et cet
     * appel (course, double-clic) : au contrôleur de distinguer ce cas (409) d'un succès.
     */
    public function cancelReservation(Wish $wish, User $user): bool
    {
        $wishId = $wish->getId();
        if (null === $wishId) {
            return false;
        }

        $cancelled = $this->wishRepository->cancelReservationIfReservedBy($wishId, (int) $user->getId());
        if ($cancelled) {
            // Même raison que dans reserve() : l'UPDATE bulk ci-dessus contourne le suivi des
            // modifications de l'EntityManager, $wish en mémoire garderait reservedAt/reservedBy.
            $this->entityManager->refresh($wish);
        }

        return $cancelled;
    }

    private function normalizePrice(mixed $price): ?string
    {
        if (null === $price || '' === $price || !is_numeric($price)) {
            return null;
        }

        return number_format((float) $price, 2, '.', '');
    }
}
