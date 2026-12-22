<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\GiftListDTO;
use App\Entity\GiftList;
use App\Entity\ShareLink;
use App\Entity\User;
use App\Exception\GiftListNotFoundException;
use App\Exception\ShareLinkCreationException;
use App\Security\Voter\ListVoter;
use App\Service\GiftListService;
use App\Service\ShareLinkService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/lists')]
#[IsGranted('ROLE_USER')]
class GiftListController extends AbstractController
{
    public function __construct(
        private readonly GiftListService $giftListService,
        private readonly ShareLinkService $shareLinkService,
        private readonly SerializerInterface $serializer,
        private readonly NormalizerInterface $normalizer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'api_lists_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(50, max(1, $request->query->getInt('limit', 20)));

        $result = $this->giftListService->getUserLists($this->getAuthenticatedUser(), $page, $limit);

        return new JsonResponse([
            'lists' => $this->normalizeLists($result['lists']),
            'pagination' => $result['pagination'],
        ], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'api_lists_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $giftList = $this->getAuthorizedList($id, ListVoter::VIEW);
        if ($giftList instanceof JsonResponse) {
            return $giftList;
        }

        return new JsonResponse([
            'list' => $this->normalizeList($giftList),
        ], Response::HTTP_OK);
    }

    #[Route('', name: 'api_lists_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $parsed = $this->parseAndValidate($request, ['Default', 'create'], false);
        if ($parsed instanceof JsonResponse) {
            return $parsed;
        }

        $giftList = $this->giftListService->create($this->getAuthenticatedUser(), $parsed['dto']);

        return new JsonResponse([
            'message' => 'Liste créée avec succès.',
            'list' => $this->normalizeList($giftList),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_lists_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $giftList = $this->getAuthorizedList($id, ListVoter::EDIT);
        if ($giftList instanceof JsonResponse) {
            return $giftList;
        }

        $isPartial = 'PATCH' === $request->getMethod();
        $groups = $isPartial ? ['Default', 'partial'] : ['Default', 'replace'];

        $parsed = $this->parseAndValidate($request, $groups, $isPartial);
        if ($parsed instanceof JsonResponse) {
            return $parsed;
        }

        $payload = $parsed['payload'];
        $hasTitle = array_key_exists('title', $payload);
        $hasDescription = array_key_exists('description', $payload);

        if ($isPartial && !$hasTitle && !$hasDescription) {
            return new JsonResponse([
                'message' => 'Données non conformes.',
                'errors' => [
                    'general' => ['Au moins un champ doit être fourni pour une mise à jour.'],
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $updatedList = $this->giftListService->update(
            $giftList,
            $parsed['dto'],
            !$isPartial || $hasDescription
        );

        return new JsonResponse([
            'message' => 'Liste mise à jour avec succès.',
            'list' => $this->normalizeList($updatedList),
        ], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'api_lists_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $giftList = $this->getAuthorizedList($id, ListVoter::DELETE);
        if ($giftList instanceof JsonResponse) {
            return $giftList;
        }

        $this->giftListService->delete($giftList);

        return new JsonResponse([
            'message' => 'Liste supprimée avec succès.',
        ], Response::HTTP_OK);
    }

    #[Route('/{id}/share', name: 'api_lists_share', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function share(int $id): JsonResponse
    {
        $giftList = $this->getAuthorizedList($id, ListVoter::EDIT);
        if ($giftList instanceof JsonResponse) {
            return $giftList;
        }

        try {
            $shareLink = $this->shareLinkService->getOrCreateForList($giftList);
        } catch (ShareLinkCreationException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse([
            'shareLink' => $this->normalizeShareLink($shareLink),
        ], Response::HTTP_OK);
    }

    private function getAuthenticatedUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Utilisateur non authentifié.');
        }

        return $user;
    }

    private function getAuthorizedList(int $id, string $permission): GiftList|JsonResponse
    {
        try {
            $giftList = $this->giftListService->findByIdOrFail($id);
        } catch (GiftListNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted($permission, $giftList);

        return $giftList;
    }

    /**
     * @param list<string> $groups
     *
     * @return array{dto: GiftListDTO, payload: array<string, mixed>}|JsonResponse
     */
    private function parseAndValidate(Request $request, array $groups, bool $isPartial): array|JsonResponse
    {
        $content = $request->getContent();
        if ('' === $content) {
            return new JsonResponse([
                'message' => 'Corps de la requête vide.',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($decoded)) {
                return new JsonResponse([
                    'message' => 'Format JSON invalide.',
                ], Response::HTTP_BAD_REQUEST);
            }

            /** @var GiftListDTO $dto */
            $dto = $this->serializer->deserialize($content, GiftListDTO::class, 'json');
        } catch (\Throwable) {
            return new JsonResponse([
                'message' => 'Format JSON invalide.',
            ], Response::HTTP_BAD_REQUEST);
        }

        if (null !== $dto->title) {
            $dto->title = trim($dto->title);
        }

        if (null !== $dto->description) {
            $dto->description = trim($dto->description);
        }

        /** @var array<string, mixed> $payload */
        $payload = $decoded;
        $errors = [];

        if ($isPartial && array_key_exists('title', $payload) && null === $dto->title) {
            $errors['title'][] = 'Le titre de la liste ne peut pas être vide.';
        }

        $violations = $this->validator->validate($dto, null, $groups);
        if (count($violations) > 0) {
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()][] = $violation->getMessage();
            }
        }

        if (count($errors) > 0) {
            return new JsonResponse([
                'message' => 'Données non conformes.',
                'errors' => $errors,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return [
            'dto' => $dto,
            'payload' => $payload,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeList(GiftList $giftList): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = $this->normalizer->normalize($giftList, 'json', ['groups' => ['list:read']]);

        return $normalized;
    }

    /**
     * @param list<GiftList> $giftLists
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeLists(array $giftLists): array
    {
        /** @var list<array<string, mixed>> $normalized */
        $normalized = $this->normalizer->normalize($giftLists, 'json', ['groups' => ['list:read']]);

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeShareLink(ShareLink $shareLink): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = $this->normalizer->normalize($shareLink, 'json', ['groups' => ['share_link:read']]);

        return $normalized;
    }
}
