<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\WishDTO;
use App\Entity\GiftList;
use App\Entity\Wish;
use App\Exception\GiftListNotFoundException;
use App\Exception\WishNotFoundException;
use App\Security\Voter\ListVoter;
use App\Security\Voter\WishVoter;
use App\Service\GiftListService;
use App\Service\WishService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[IsGranted('ROLE_USER')]
class WishController extends AbstractController
{
    public function __construct(
        private readonly WishService $wishService,
        private readonly GiftListService $giftListService,
        private readonly SerializerInterface $serializer,
        private readonly NormalizerInterface $normalizer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('/api/lists/{listId}/wishes', name: 'api_list_wishes_index', requirements: ['listId' => '\d+'], methods: ['GET'])]
    public function index(int $listId, Request $request): JsonResponse
    {
        $giftList = $this->getAuthorizedList($listId, ListVoter::VIEW);
        if ($giftList instanceof JsonResponse) {
            return $giftList;
        }

        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(50, max(1, $request->query->getInt('limit', 20)));

        $result = $this->wishService->getListWishes($giftList, $page, $limit);

        return new JsonResponse([
            'wishes' => $this->normalizeWishes($result['wishes']),
            'pagination' => $result['pagination'],
        ], Response::HTTP_OK);
    }

    #[Route('/api/lists/{listId}/wishes', name: 'api_list_wishes_create', requirements: ['listId' => '\d+'], methods: ['POST'])]
    public function create(int $listId, Request $request): JsonResponse
    {
        $giftList = $this->getAuthorizedList($listId, ListVoter::EDIT);
        if ($giftList instanceof JsonResponse) {
            return $giftList;
        }

        $parsed = $this->parseAndValidate($request, ['Default', 'create'], false);
        if ($parsed instanceof JsonResponse) {
            return $parsed;
        }

        $wish = $this->wishService->create($giftList, $parsed['dto']);

        return new JsonResponse([
            'message' => 'Souhait ajouté avec succès.',
            'wish' => $this->normalizeWish($wish),
        ], Response::HTTP_CREATED);
    }

    #[Route('/api/wishes/{id}', name: 'api_wishes_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $wish = $this->getAuthorizedWish($id, WishVoter::EDIT);
        if ($wish instanceof JsonResponse) {
            return $wish;
        }

        $isPartial = 'PATCH' === $request->getMethod();
        $groups = $isPartial ? ['Default', 'partial'] : ['Default', 'replace'];

        $parsed = $this->parseAndValidate($request, $groups, $isPartial);
        if ($parsed instanceof JsonResponse) {
            return $parsed;
        }

        $payload = $parsed['payload'];
        $allowedKeys = ['title', 'comment', 'price', 'websiteUrl', 'pictureUrl'];
        $hasAnyField = count(array_intersect($allowedKeys, array_keys($payload))) > 0;

        if ($isPartial && !$hasAnyField) {
            return new JsonResponse([
                'message' => 'Données non conformes.',
                'errors' => [
                    'general' => ['Au moins un champ doit être fourni pour une mise à jour.'],
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $updatedWish = $this->wishService->update($wish, $parsed['dto'], $isPartial, $payload);

        return new JsonResponse([
            'message' => 'Souhait mis à jour avec succès.',
            'wish' => $this->normalizeWish($updatedWish),
        ], Response::HTTP_OK);
    }

    #[Route('/api/wishes/{id}', name: 'api_wishes_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $wish = $this->getAuthorizedWish($id, WishVoter::DELETE);
        if ($wish instanceof JsonResponse) {
            return $wish;
        }

        $this->wishService->delete($wish);

        return new JsonResponse([
            'message' => 'Souhait supprimé avec succès.',
        ], Response::HTTP_OK);
    }

    private function getAuthorizedList(int $listId, string $permission): GiftList|JsonResponse
    {
        try {
            $giftList = $this->giftListService->findByIdOrFail($listId);
        } catch (GiftListNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted($permission, $giftList);

        return $giftList;
    }

    private function getAuthorizedWish(int $id, string $permission): Wish|JsonResponse
    {
        try {
            $wish = $this->wishService->findByIdOrFail($id);
        } catch (WishNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted($permission, $wish);

        return $wish;
    }

    /**
     * @param list<string> $groups
     *
     * @return array{dto: WishDTO, payload: array<string, mixed>}|JsonResponse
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

            /** @var WishDTO $dto */
            $dto = $this->serializer->deserialize($content, WishDTO::class, 'json');
        } catch (\Throwable) {
            return new JsonResponse([
                'message' => 'Format JSON invalide.',
            ], Response::HTTP_BAD_REQUEST);
        }

        if (null !== $dto->title) {
            $dto->title = trim($dto->title);
        }

        $dto->comment = $this->normalizeOptionalString($dto->comment);
        $dto->websiteUrl = $this->normalizeOptionalString($dto->websiteUrl);
        $dto->pictureUrl = $this->normalizeOptionalString($dto->pictureUrl);

        if ('' === $dto->price) {
            $dto->price = null;
        }

        /** @var array<string, mixed> $payload */
        $payload = $decoded;
        $errors = [];

        if ($isPartial && array_key_exists('title', $payload) && null === $dto->title) {
            $errors['title'][] = 'Le titre du souhait ne peut pas être vide.';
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

    private function normalizeOptionalString(?string $value): ?string
    {
        if (null === $value) {
            return null;
        }

        $trimmed = trim($value);

        return '' === $trimmed ? null : $trimmed;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeWish(Wish $wish): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = $this->normalizer->normalize($wish, 'json', ['groups' => ['wish:read']]);

        return $normalized;
    }

    /**
     * @param list<Wish> $wishes
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeWishes(array $wishes): array
    {
        /** @var list<array<string, mixed>> $normalized */
        $normalized = $this->normalizer->normalize($wishes, 'json', ['groups' => ['wish:read']]);

        return $normalized;
    }
}
