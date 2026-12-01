<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\GiftListDTO;
use App\Entity\GiftList;
use App\Entity\User;
use App\Exception\GiftListNotFoundException;
use App\Repository\GiftListRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

class GiftListService
{
    public function __construct(
        private readonly GiftListRepository $giftListRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly HtmlSanitizerInterface $htmlSanitizer,
    ) {
    }

    /**
     * Récupère les listes paginées d'un membre connecté avec métadonnées de pagination.
     *
     * @return array{
     *     lists: list<GiftList>,
     *     pagination: array{page: int, limit: int, total: int, totalPages: int}
     * }
     */
    public function getUserLists(User $user, int $page = 1, int $limit = 20): array
    {
        $total = $this->giftListRepository->countByUser($user);
        $totalPages = max(1, (int) ceil($total / $limit));
        $lists = $this->giftListRepository->findPaginatedByUser($user, $page, $limit);

        return [
            'lists' => $lists,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => $totalPages,
            ],
        ];
    }

    /**
     * Recherche une liste par son identifiant ou lève une exception métier si absente.
     *
     * @throws GiftListNotFoundException
     */
    public function findByIdOrFail(int $id): GiftList
    {
        $giftList = $this->giftListRepository->find($id);
        if (!$giftList) {
            throw new GiftListNotFoundException('Liste introuvable.');
        }

        return $giftList;
    }

    /**
     * Crée une nouvelle liste rattachée au propriétaire authentifié après sanitisation.
     */
    public function create(User $owner, GiftListDTO $dto): GiftList
    {
        $giftList = new GiftList();
        $giftList->setTitle($this->sanitizePlainText((string) $dto->title));
        $giftList->setDescription($this->sanitizeNullableDescription($dto->description));
        $giftList->setUser($owner);

        $this->entityManager->persist($giftList);
        $this->entityManager->flush();

        return $giftList;
    }

    /**
     * Met à jour le titre et/ou la description d'une liste existante après sanitisation.
     */
    public function update(GiftList $giftList, GiftListDTO $dto, bool $shouldUpdateDescription): GiftList
    {
        if (null !== $dto->title) {
            $giftList->setTitle($this->sanitizePlainText($dto->title));
        }

        if ($shouldUpdateDescription) {
            $giftList->setDescription($this->sanitizeNullableDescription($dto->description));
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

    private function sanitizePlainText(string $value): string
    {
        // HtmlSanitizer supprime les balises dangereuses et leur contenu (<script>, <style>, etc.)
        // puis strip_tags retire les éventuelles balises de mise en forme restantes (ex: <b>)
        $sanitized = strip_tags($this->htmlSanitizer->sanitize($value));
        // Rétablit les guillemets/esperluettes courants sans jamais décoder &lt; ou &gt;
        $restored = str_replace(
            ['&amp;', '&#38;', '&#039;', '&apos;', '&quot;', '&#34;'],
            ['&', '&', "'", "'", '"', '"'],
            $sanitized
        );

        return trim($restored);
    }

    private function sanitizeNullableDescription(?string $description): ?string
    {
        if (null === $description) {
            return null;
        }

        $sanitized = $this->sanitizePlainText($description);

        return '' === $sanitized ? null : $sanitized;
    }
}
