<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Exception\CannotFollowOwnListException;
use App\Exception\ShareLinkNotFoundException;
use App\Service\FollowedListService;
use App\Service\ShareLinkService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/followed-lists')]
#[IsGranted('ROLE_USER')]
class FollowedListController extends AbstractController
{
    public function __construct(
        private readonly FollowedListService $followedListService,
        private readonly ShareLinkService $shareLinkService,
    ) {
    }

    #[Route('', name: 'api_followed_lists_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return new JsonResponse([
            'followedLists' => $this->followedListService->getFollowedListsForUser($this->getAuthenticatedUser()),
        ], Response::HTTP_OK);
    }

    #[Route('/{token}', name: 'api_followed_lists_follow', methods: ['POST'])]
    public function follow(string $token): JsonResponse
    {
        try {
            $shareLink = $this->shareLinkService->findByTokenOrFail($token);
        } catch (ShareLinkNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        $giftList = $shareLink->getList();
        if (null === $giftList) {
            return new JsonResponse(['message' => 'Liste introuvable.'], Response::HTTP_NOT_FOUND);
        }

        try {
            $followedList = $this->followedListService->follow($this->getAuthenticatedUser(), $giftList);
        } catch (CannotFollowOwnListException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_FORBIDDEN);
        }

        return new JsonResponse([
            'message' => 'Liste suivie avec succès.',
            'followedList' => $followedList,
        ], Response::HTTP_CREATED);
    }

    #[Route('/{token}', name: 'api_followed_lists_unfollow', methods: ['DELETE'])]
    public function unfollow(string $token): JsonResponse
    {
        // Scopé au jeton de partage plutôt qu'à l'identifiant séquentiel de la liste (jamais
        // exposé par `shared_list:read`) : même principe de sécurité que reserve()/
        // cancelReservation() (#13/#15).
        try {
            $shareLink = $this->shareLinkService->findByTokenOrFail($token);
        } catch (ShareLinkNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        $giftList = $shareLink->getList();
        if (null === $giftList) {
            return new JsonResponse(['message' => 'Liste introuvable.'], Response::HTTP_NOT_FOUND);
        }

        if (!$this->followedListService->unfollow($this->getAuthenticatedUser(), $giftList)) {
            return new JsonResponse(['message' => 'Vous ne suivez pas cette liste.'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(['message' => 'Liste retirée de vos favoris.'], Response::HTTP_OK);
    }

    private function getAuthenticatedUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Utilisateur non authentifié.');
        }

        return $user;
    }
}
