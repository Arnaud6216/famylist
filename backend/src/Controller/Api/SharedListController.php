<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\GiftList;
use App\Entity\User;
use App\Entity\Wish;
use App\Exception\ShareLinkNotFoundException;
use App\Repository\WishRepository;
use App\Service\ShareLinkService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

#[Route('/api/shared-lists')]
class SharedListController extends AbstractController
{
    public function __construct(
        private readonly ShareLinkService $shareLinkService,
        private readonly WishRepository $wishRepository,
        private readonly NormalizerInterface $normalizer,
    ) {
    }

    #[Route('/{token}', name: 'api_shared_lists_show', methods: ['GET'])]
    public function show(string $token, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        try {
            $shareLink = $this->shareLinkService->findByTokenOrFail($token);
        } catch (ShareLinkNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        $giftList = $shareLink->getList();
        if (null === $giftList) {
            return new JsonResponse(['message' => 'Lien de partage introuvable.'], Response::HTTP_NOT_FOUND);
        }

        // RG-CONSULT-02 : le propriétaire ne doit jamais voir l'état de réservation de ses
        // propres cadeaux, même via son propre lien de partage public.
        $isOwner = null !== $user && $giftList->getUser()?->getId() === $user->getId();

        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(50, max(1, $request->query->getInt('limit', 20)));

        $total = $this->wishRepository->countByList($giftList);
        $totalPages = max(1, (int) ceil($total / $limit));
        $wishes = $this->wishRepository->findPaginatedByList($giftList, $page, $limit);

        return new JsonResponse([
            'list' => $this->normalizeSharedList($giftList),
            'wishes' => $this->normalizeSharedWishes($wishes, $isOwner),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => $totalPages,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeSharedList(GiftList $giftList): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = $this->normalizer->normalize($giftList, 'json', ['groups' => ['shared_list:read']]);

        return $normalized;
    }

    /**
     * @param list<Wish> $wishes
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeSharedWishes(array $wishes, bool $isOwner): array
    {
        return array_map(
            function (Wish $wish) use ($isOwner): array {
                /** @var array<string, mixed> $normalized */
                $normalized = $this->normalizer->normalize($wish, 'json', ['groups' => ['shared_wish:read']]);

                // RG-CONSULT-03/04 : seul un booléen neutre est exposé, jamais la date de
                // réservation ni l'identité du réservant (déjà exclues de shared_wish:read).
                $normalized['reserved'] = !$isOwner && null !== $wish->getReservedAt();

                return $normalized;
            },
            $wishes
        );
    }
}
