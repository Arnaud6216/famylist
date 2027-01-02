<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\GiftList;
use App\Entity\User;
use App\Entity\Wish;
use App\Exception\ShareLinkNotFoundException;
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
        private readonly NormalizerInterface $normalizer,
    ) {
    }

    #[Route('/{token}', name: 'api_shared_lists_show', methods: ['GET'])]
    public function show(string $token, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(50, max(1, $request->query->getInt('limit', 20)));

        try {
            $view = $this->shareLinkService->getPublicView($token, $user, $page, $limit);
        } catch (ShareLinkNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse([
            'list' => $this->normalizeSharedList($view['giftList']),
            'isOwner' => $view['isOwner'],
            'isFollowing' => $view['isFollowing'],
            'wishes' => $this->normalizeSharedWishes($view['wishes']),
            'pagination' => $view['pagination'],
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
     * @param list<array{wish: Wish, reserved: bool, reservedByMe: bool}> $wishesWithReservationState
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeSharedWishes(array $wishesWithReservationState): array
    {
        return array_map(
            function (array $item): array {
                /** @var array<string, mixed> $normalized */
                $normalized = $this->normalizer->normalize($item['wish'], 'json', ['groups' => ['shared_wish:read']]);
                $normalized['reserved'] = $item['reserved'];
                $normalized['reservedByMe'] = $item['reservedByMe'];

                return $normalized;
            },
            $wishesWithReservationState
        );
    }
}
