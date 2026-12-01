<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\GiftListDTO;
use App\Entity\GiftList;
use App\Entity\User;
use App\Repository\GiftListRepository;
use App\Security\Voter\ListVoter;
use App\Service\GiftListService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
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
        private readonly GiftListRepository $giftListRepository,
        private readonly SerializerInterface $serializer,
        private readonly NormalizerInterface $normalizer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'api_lists_index', methods: ['GET'])]
    public function index(#[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return new JsonResponse(['message' => 'Non authentifié.'], Response::HTTP_UNAUTHORIZED);
        }

        $lists = $this->giftListService->getUserLists($user);

        return new JsonResponse([
            'lists' => $this->normalizeLists($lists),
        ], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'api_lists_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $giftList = $this->giftListRepository->find($id);
        if (!$giftList) {
            return new JsonResponse(['message' => 'Liste introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(ListVoter::VIEW, $giftList);

        return new JsonResponse([
            'list' => $this->normalizeList($giftList),
        ], Response::HTTP_OK);
    }

    #[Route('', name: 'api_lists_create', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return new JsonResponse(['message' => 'Non authentifié.'], Response::HTTP_UNAUTHORIZED);
        }

        $parsed = $this->parseAndValidate($request, ['Default', 'create']);
        if ($parsed instanceof JsonResponse) {
            return $parsed;
        }

        $giftList = $this->giftListService->create($user, $parsed['dto']);

        return new JsonResponse([
            'message' => 'Liste créée avec succès.',
            'list' => $this->normalizeList($giftList),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_lists_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $giftList = $this->giftListRepository->find($id);
        if (!$giftList) {
            return new JsonResponse(['message' => 'Liste introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(ListVoter::EDIT, $giftList);

        $isPartial = 'PATCH' === $request->getMethod();
        $groups = $isPartial ? ['Default', 'partial'] : ['Default', 'replace'];

        $parsed = $this->parseAndValidate($request, $groups);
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
        $giftList = $this->giftListRepository->find($id);
        if (!$giftList) {
            return new JsonResponse(['message' => 'Liste introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted(ListVoter::DELETE, $giftList);

        $this->giftListService->delete($giftList);

        return new JsonResponse([
            'message' => 'Liste supprimée avec succès.',
        ], Response::HTTP_OK);
    }

    /**
     * @param list<string> $groups
     *
     * @return array{dto: GiftListDTO, payload: array<string, mixed>}|JsonResponse
     */
    private function parseAndValidate(Request $request, array $groups): array|JsonResponse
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

        $violations = $this->validator->validate($dto, null, $groups);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()][] = $violation->getMessage();
            }

            return new JsonResponse([
                'message' => 'Données non conformes.',
                'errors' => $errors,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        /** @var array<string, mixed> $payload */
        $payload = $decoded;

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
}
