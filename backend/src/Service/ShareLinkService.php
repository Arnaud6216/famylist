<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\GiftList;
use App\Entity\ShareLink;
use App\Entity\User;
use App\Entity\Wish;
use App\Exception\ShareLinkCreationException;
use App\Exception\ShareLinkNotFoundException;
use App\Repository\FollowedListRepository;
use App\Repository\ShareLinkRepository;
use App\Repository\WishRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

class ShareLinkService
{
    public function __construct(
        private readonly ShareLinkRepository $shareLinkRepository,
        private readonly WishRepository $wishRepository,
        private readonly FollowedListRepository $followedListRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ShareTokenGenerator $shareTokenGenerator,
    ) {
    }

    /**
     * Retourne le lien de partage existant d'une liste, ou en crée un nouveau si absent (RG-SHARE-02 : 1:1 strict).
     *
     * Deux requêtes concurrentes pour la même liste peuvent toutes deux constater l'absence de
     * lien avant qu'aucune n'ait persisté : la contrainte UNIQUE de `share_links.list_id` fait
     * alors échouer la seconde insertion. On récupère dans ce cas le lien créé par la requête
     * concurrente plutôt que de laisser l'erreur remonter en 500.
     */
    public function getOrCreateForList(GiftList $giftList): ShareLink
    {
        $existing = $this->shareLinkRepository->findOneByList($giftList);
        if (null !== $existing) {
            return $existing;
        }

        $shareLink = new ShareLink();
        $shareLink->setToken($this->shareTokenGenerator->generate());
        $shareLink->setList($giftList);

        try {
            $this->entityManager->persist($shareLink);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // Doctrine ferme l'EntityManager après un flush() en échec : la lecture ci-dessous
            // reste possible, mais toute nouvelle écriture sur $this->entityManager plus tard
            // dans la même requête échouerait avec EntityManagerClosed. Si ce service devait un
            // jour écrire à nouveau après cet appel, il faudrait résoudre un manager frais via
            // ManagerRegistry::resetManager() plutôt que de réutiliser celui-ci.
            $concurrent = $this->shareLinkRepository->findOneByList($giftList);
            if (null !== $concurrent) {
                return $concurrent;
            }

            throw new ShareLinkCreationException('Impossible de générer le lien de partage.');
        }

        return $shareLink;
    }

    /**
     * Résout un lien de partage par son jeton ou lève une exception métier si absent (RG-SHARE-04).
     *
     * @throws ShareLinkNotFoundException
     */
    public function findByTokenOrFail(string $token): ShareLink
    {
        $shareLink = $this->shareLinkRepository->findOneByToken($token);
        if (null === $shareLink) {
            throw new ShareLinkNotFoundException('Lien de partage introuvable.');
        }

        return $shareLink;
    }

    /**
     * Résout la vue publique d'une liste partagée : la liste, ses souhaits paginés associés à
     * leur indicateur de réservation anonymisé, et les métadonnées de pagination.
     *
     * RG-CONSULT-02 : si le visiteur authentifié est le propriétaire de la liste, aucun souhait
     * n'est jamais marqué réservé, même via son propre lien public (préservation de la surprise).
     * RG-CONSULT-03/04 : pour les tiers, seul un booléen neutre est calculé ici — jamais la date
     * de réservation, qui reste exclue des groupes de sérialisation publics et ne quitte donc
     * jamais ce service. reservedByMe (RG-RESERV-06) expose uniquement au visiteur lui-même
     * s'il est l'auteur de SA PROPRE réservation — jamais l'identité du réservant à un tiers.
     *
     * @return array{
     *     giftList: GiftList,
     *     isOwner: bool,
     *     isFollowing: bool,
     *     wishes: list<array{wish: Wish, reserved: bool, reservedByMe: bool}>,
     *     pagination: array{page: int, limit: int, total: int, totalPages: int}
     * }
     *
     * @throws ShareLinkNotFoundException
     */
    public function getPublicView(string $token, ?User $viewer, int $page, int $limit): array
    {
        $shareLink = $this->findByTokenOrFail($token);
        $giftList = $shareLink->getList();
        if (null === $giftList) {
            throw new ShareLinkNotFoundException('Lien de partage introuvable.');
        }

        $isOwner = null !== $viewer && $giftList->getUser()?->getId() === $viewer->getId();
        // RG-FOLLOW : un propriétaire ne peut jamais suivre sa propre liste (#16), inutile de
        // vérifier en base dans ce cas — jamais d'entrée FollowedList possible pour lui ici.
        $isFollowing = !$isOwner && null !== $viewer
            && null !== $this->followedListRepository->findOneByUserAndList($viewer, $giftList);

        // Re-borne défensivement page/limit (division par zéro, fetch non borné) : le
        // contrôleur le fait déjà, mais cette méthode publique ne doit pas dépendre de cet
        // unique appelant si un futur appelant (commande console, autre contrôleur...) oublie
        // de le faire.
        $page = max(1, $page);
        $limit = min(50, max(1, $limit));

        $total = $this->wishRepository->countByList($giftList);
        $totalPages = max(1, (int) ceil($total / $limit));
        $wishes = $this->wishRepository->findPaginatedByList($giftList, $page, $limit);

        $wishesWithReservationState = array_map(
            static fn (Wish $wish): array => [
                'wish' => $wish,
                'reserved' => !$isOwner && null !== $wish->getReservedAt(),
                'reservedByMe' => !$isOwner && null !== $viewer
                    && $wish->getReservedBy()?->getId() === $viewer->getId(),
            ],
            $wishes
        );

        return [
            'giftList' => $giftList,
            'isOwner' => $isOwner,
            'isFollowing' => $isFollowing,
            'wishes' => $wishesWithReservationState,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => $totalPages,
            ],
        ];
    }
}
