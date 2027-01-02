<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\WishDTO;
use App\Entity\GiftList;
use App\Entity\User;
use App\Entity\Wish;
use App\Exception\GiftListNotFoundException;
use App\Exception\ShareLinkNotFoundException;
use App\Exception\WishNotFoundException;
use App\Security\Voter\ListVoter;
use App\Security\Voter\WishVoter;
use App\Service\GiftListService;
use App\Service\ShareLinkService;
use App\Service\TextSanitizer;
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
    private const ALLOWED_UPDATE_FIELDS = ['title', 'comment', 'price', 'websiteUrl', 'pictureUrl'];

    public function __construct(
        private readonly WishService $wishService,
        private readonly GiftListService $giftListService,
        private readonly ShareLinkService $shareLinkService,
        private readonly TextSanitizer $textSanitizer,
        private readonly SerializerInterface $serializer,
        private readonly NormalizerInterface $normalizer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('/api/lists/{listId}/wishes', name: 'api_list_wishes_index', requirements: ['listId' => '\d+'], methods: ['GET'])]
    public function index(int $listId, Request $request): JsonResponse
    {
        $giftList = $this->resolveAuthorized(fn (): GiftList => $this->giftListService->findByIdOrFail($listId), ListVoter::VIEW);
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
        $giftList = $this->resolveAuthorized(fn (): GiftList => $this->giftListService->findByIdOrFail($listId), ListVoter::EDIT);
        if ($giftList instanceof JsonResponse) {
            return $giftList;
        }

        $dto = $this->parseAndValidate($request, ['Default', 'create'], false);
        if ($dto instanceof JsonResponse) {
            return $dto;
        }

        $wish = $this->wishService->create($giftList, $dto);

        return new JsonResponse([
            'message' => 'Souhait ajouté avec succès.',
            'wish' => $this->normalizeWish($wish),
        ], Response::HTTP_CREATED);
    }

    #[Route('/api/wishes/{id}', name: 'api_wishes_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $wish = $this->resolveAuthorized(fn (): Wish => $this->wishService->findByIdOrFail($id), WishVoter::EDIT);
        if ($wish instanceof JsonResponse) {
            return $wish;
        }

        $isPartial = 'PATCH' === $request->getMethod();
        $groups = $isPartial ? ['Default', 'partial'] : ['Default', 'replace'];

        $dto = $this->parseAndValidate($request, $groups, $isPartial);
        if ($dto instanceof JsonResponse) {
            return $dto;
        }

        if ($isPartial && !$dto->hasAnyProvidedField(self::ALLOWED_UPDATE_FIELDS)) {
            return new JsonResponse([
                'message' => 'Données non conformes.',
                'errors' => [
                    'general' => ['Au moins un champ doit être fourni pour une mise à jour.'],
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $updatedWish = $this->wishService->update($wish, $dto, $isPartial);

        return new JsonResponse([
            'message' => 'Souhait mis à jour avec succès.',
            'wish' => $this->normalizeWish($updatedWish),
        ], Response::HTTP_OK);
    }

    #[Route('/api/wishes/{id}', name: 'api_wishes_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $wish = $this->resolveAuthorized(fn (): Wish => $this->wishService->findByIdOrFail($id), WishVoter::DELETE);
        if ($wish instanceof JsonResponse) {
            return $wish;
        }

        $this->wishService->delete($wish);

        return new JsonResponse([
            'message' => 'Souhait supprimé avec succès.',
        ], Response::HTTP_OK);
    }

    #[Route('/api/shared-lists/{token}/wishes/{id}/reserve', name: 'api_wishes_reserve', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reserve(string $token, int $id): JsonResponse
    {
        // Le jeton de partage prouve que l'appelant s'est vu communiquer cette liste précise :
        // sans cette vérification, WishVoter::RESERVE (qui ne contrôle que la non-propriété)
        // laisserait n'importe quel utilisateur authentifié réserver n'importe quel souhait du
        // système en devinant son identifiant séquentiel, liste jamais partagée avec lui comprise.
        try {
            $shareLink = $this->shareLinkService->findByTokenOrFail($token);
        } catch (ShareLinkNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        $wish = $this->resolveAuthorized(fn (): Wish => $this->wishService->findByIdOrFail($id), WishVoter::RESERVE);
        if ($wish instanceof JsonResponse) {
            return $wish;
        }

        if ($wish->getGiftList()?->getId() !== $shareLink->getList()?->getId()) {
            return new JsonResponse(['message' => 'Souhait introuvable.'], Response::HTTP_NOT_FOUND);
        }

        /** @var User $user */
        $user = $this->getUser();

        if (!$this->wishService->reserve($wish, $user)) {
            return new JsonResponse([
                'message' => 'Ce cadeau vient tout juste d\'être réservé par un autre proche.',
            ], Response::HTTP_CONFLICT);
        }

        return new JsonResponse([
            'message' => 'Réservation effectuée avec succès.',
            'wish' => $this->normalizeReservedWish($wish),
        ], Response::HTTP_OK);
    }

    #[Route('/api/shared-lists/{token}/wishes/{id}/reserve', name: 'api_wishes_cancel_reservation', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function cancelReservation(string $token, int $id): JsonResponse
    {
        // Même scoping au lien de partage que reserve() : sans cette vérification, WishVoter::
        // CANCEL_RESERVATION (qui ne contrôle que le lien réservant <-> souhait) laisserait
        // l'ancien réservant agir sur un souhait dont le lien de partage ne lui a jamais été
        // communiqué, s'il en devine l'identifiant séquentiel.
        try {
            $shareLink = $this->shareLinkService->findByTokenOrFail($token);
        } catch (ShareLinkNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        $wish = $this->resolveAuthorized(fn (): Wish => $this->wishService->findByIdOrFail($id), WishVoter::CANCEL_RESERVATION);
        if ($wish instanceof JsonResponse) {
            return $wish;
        }

        if ($wish->getGiftList()?->getId() !== $shareLink->getList()?->getId()) {
            return new JsonResponse(['message' => 'Souhait introuvable.'], Response::HTTP_NOT_FOUND);
        }

        /** @var User $user */
        $user = $this->getUser();

        if (!$this->wishService->cancelReservation($wish, $user)) {
            return new JsonResponse([
                'message' => 'Cette réservation a déjà été annulée.',
            ], Response::HTTP_CONFLICT);
        }

        return new JsonResponse([
            'message' => 'Réservation annulée avec succès.',
            'wish' => $this->normalizeCancelledWish($wish),
        ], Response::HTTP_OK);
    }

    /**
     * @template T of GiftList|Wish
     *
     * @param callable(): T $finder
     *
     * @return T|JsonResponse
     */
    private function resolveAuthorized(callable $finder, string $permission): GiftList|Wish|JsonResponse
    {
        try {
            $resource = $finder();
        } catch (GiftListNotFoundException|WishNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted($permission, $resource);

        return $resource;
    }

    /**
     * @param list<string> $groups
     */
    private function parseAndValidate(Request $request, array $groups, bool $isPartial): WishDTO|JsonResponse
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

        /** @var list<string> $providedFields */
        $providedFields = array_values(array_filter(array_keys($decoded), 'is_string'));
        $dto->markProvidedFields($providedFields);
        $dto->sanitizeWith($this->textSanitizer);

        $errors = [];

        if ($isPartial && $dto->hasProvidedField('title') && null === $dto->title) {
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

        return $dto;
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

    /**
     * @return array<string, mixed>
     */
    private function normalizeReservedWish(Wish $wish): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = $this->normalizer->normalize($wish, 'json', ['groups' => ['shared_wish:read']]);
        // Cette réponse n'est renvoyée qu'à l'appelant dont la réservation vient de réussir
        // (WishVoter::RESERVE interdit déjà le propriétaire) : reservedByMe vaut donc toujours
        // true ici, sans recalcul nécessaire.
        $normalized['reserved'] = true;
        $normalized['reservedByMe'] = true;

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeCancelledWish(Wish $wish): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = $this->normalizer->normalize($wish, 'json', ['groups' => ['shared_wish:read']]);
        // Cette réponse n'est renvoyée qu'à l'appelant dont l'annulation vient de réussir
        // (WishVoter::CANCEL_RESERVATION exige déjà qu'il était le réservant) : reserved et
        // reservedByMe valent donc toujours false ici, sans recalcul nécessaire.
        $normalized['reserved'] = false;
        $normalized['reservedByMe'] = false;

        return $normalized;
    }
}
