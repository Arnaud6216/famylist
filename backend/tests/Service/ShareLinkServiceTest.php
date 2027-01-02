<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\FollowedList;
use App\Entity\GiftList;
use App\Entity\ShareLink;
use App\Entity\User;
use App\Entity\Wish;
use App\Repository\FollowedListRepository;
use App\Repository\ShareLinkRepository;
use App\Repository\WishRepository;
use App\Service\ShareLinkService;
use App\Service\ShareTokenGenerator;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class ShareLinkServiceTest extends TestCase
{
    public function testGetOrCreateForListReturnsExistingLinkWhenAlreadyPresent(): void
    {
        $giftList = new GiftList();
        $existingLink = new ShareLink();

        $repository = $this->createMock(ShareLinkRepository::class);
        $repository->expects($this->once())
            ->method('findOneByList')
            ->with($giftList)
            ->willReturn($existingLink);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');

        $service = new ShareLinkService(
            $repository,
            $this->createStub(WishRepository::class),
            $this->createStub(FollowedListRepository::class),
            $entityManager,
            new ShareTokenGenerator()
        );

        $this->assertSame($existingLink, $service->getOrCreateForList($giftList));
    }

    public function testGetOrCreateForListCreatesNewLinkWhenNoneStoredYet(): void
    {
        $giftList = new GiftList();

        $repository = $this->createMock(ShareLinkRepository::class);
        $repository->expects($this->once())
            ->method('findOneByList')
            ->with($giftList)
            ->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(ShareLink::class));
        $entityManager->expects($this->once())->method('flush');

        $service = new ShareLinkService(
            $repository,
            $this->createStub(WishRepository::class),
            $this->createStub(FollowedListRepository::class),
            $entityManager,
            new ShareTokenGenerator()
        );

        $result = $service->getOrCreateForList($giftList);

        $this->assertMatchesRegularExpression('/^share-[0-9a-f]{32}$/', (string) $result->getToken());
        $this->assertSame($giftList, $result->getList());
    }

    /**
     * Simule la course concurrentielle (RG-SHARE-02) : la contrainte UNIQUE sur
     * share_links.list_id fait échouer le flush, le service doit alors renvoyer le
     * lien créé entre-temps par la requête concurrente plutôt que de laisser
     * l'exception remonter.
     */
    public function testGetOrCreateForListRecoversFromConcurrentCreation(): void
    {
        $giftList = new GiftList();
        $concurrentLink = new ShareLink();

        $repository = $this->createMock(ShareLinkRepository::class);
        $repository->expects($this->exactly(2))
            ->method('findOneByList')
            ->with($giftList)
            ->willReturnOnConsecutiveCalls(null, $concurrentLink);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist');
        $entityManager->expects($this->once())
            ->method('flush')
            ->willThrowException($this->createStub(UniqueConstraintViolationException::class));

        $service = new ShareLinkService(
            $repository,
            $this->createStub(WishRepository::class),
            $this->createStub(FollowedListRepository::class),
            $entityManager,
            new ShareTokenGenerator()
        );

        $this->assertSame($concurrentLink, $service->getOrCreateForList($giftList));
    }

    public function testGetPublicViewHidesReservedStateForTheOwner(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);

        $giftList = new GiftList();
        $giftList->setUser($owner);

        $reservedWish = new Wish();
        $reservedWish->setReservedAt(new \DateTimeImmutable());

        $shareLink = new ShareLink();
        $shareLink->setList($giftList);

        $shareLinkRepository = $this->createStub(ShareLinkRepository::class);
        $shareLinkRepository->method('findOneByToken')->willReturn($shareLink);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('countByList')->willReturn(1);
        $wishRepository->method('findPaginatedByList')->willReturn([$reservedWish]);

        $followedListRepository = $this->createStub(FollowedListRepository::class);
        $followedListRepository->method('findOneByUserAndList')->willReturn(null);

        $service = new ShareLinkService(
            $shareLinkRepository,
            $wishRepository,
            $followedListRepository,
            $this->createStub(EntityManagerInterface::class),
            new ShareTokenGenerator()
        );

        $view = $service->getPublicView('share-xxx', $owner, 1, 20);

        $this->assertTrue($view['isOwner']);
        $this->assertFalse($view['isFollowing']);
        $this->assertFalse($view['wishes'][0]['reserved']);
        $this->assertFalse($view['wishes'][0]['reservedByMe']);
    }

    public function testGetPublicViewShowsReservedStateForAnonymousOrThirdPartyVisitors(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);
        $visitor = new User();
        $this->setEntityId($visitor, 2);

        $giftList = new GiftList();
        $giftList->setUser($owner);

        $reservedWish = new Wish();
        $reservedWish->setReservedAt(new \DateTimeImmutable());

        $shareLink = new ShareLink();
        $shareLink->setList($giftList);

        $shareLinkRepository = $this->createStub(ShareLinkRepository::class);
        $shareLinkRepository->method('findOneByToken')->willReturn($shareLink);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('countByList')->willReturn(1);
        $wishRepository->method('findPaginatedByList')->willReturn([$reservedWish]);

        $followedListRepository = $this->createStub(FollowedListRepository::class);
        $followedListRepository->method('findOneByUserAndList')->willReturn(null);

        $service = new ShareLinkService(
            $shareLinkRepository,
            $wishRepository,
            $followedListRepository,
            $this->createStub(EntityManagerInterface::class),
            new ShareTokenGenerator()
        );

        $visitorView = $service->getPublicView('share-xxx', $visitor, 1, 20);
        $anonymousView = $service->getPublicView('share-xxx', null, 1, 20);

        $this->assertFalse($visitorView['isOwner']);
        $this->assertFalse($visitorView['isFollowing']);
        $this->assertTrue($visitorView['wishes'][0]['reserved']);
        $this->assertFalse($visitorView['wishes'][0]['reservedByMe']);
        $this->assertFalse($anonymousView['isOwner']);
        $this->assertFalse($anonymousView['isFollowing']);
        $this->assertTrue($anonymousView['wishes'][0]['reserved']);
        $this->assertFalse($anonymousView['wishes'][0]['reservedByMe']);
    }

    public function testGetPublicViewMarksIsFollowingForAFollowerButNeverForTheOwner(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);
        $follower = new User();
        $this->setEntityId($follower, 2);

        $giftList = new GiftList();
        $giftList->setUser($owner);

        $shareLink = new ShareLink();
        $shareLink->setList($giftList);

        $shareLinkRepository = $this->createStub(ShareLinkRepository::class);
        $shareLinkRepository->method('findOneByToken')->willReturn($shareLink);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('countByList')->willReturn(0);
        $wishRepository->method('findPaginatedByList')->willReturn([]);

        $followedListRepository = $this->createStub(FollowedListRepository::class);
        $followedListRepository->method('findOneByUserAndList')->willReturn(new FollowedList($follower, $giftList));

        $service = new ShareLinkService(
            $shareLinkRepository,
            $wishRepository,
            $followedListRepository,
            $this->createStub(EntityManagerInterface::class),
            new ShareTokenGenerator()
        );

        $followerView = $service->getPublicView('share-xxx', $follower, 1, 20);
        $this->assertTrue($followerView['isFollowing']);

        // RG-FOLLOW : même si une entrée FollowedList existait pour le propriétaire (ce qui ne
        // devrait jamais arriver), isFollowing doit rester faux pour lui (#16).
        $ownerView = $service->getPublicView('share-xxx', $owner, 1, 20);
        $this->assertFalse($ownerView['isFollowing']);
    }

    public function testGetPublicViewMarksReservedByMeForTheReserver(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);
        $reserver = new User();
        $this->setEntityId($reserver, 2);

        $giftList = new GiftList();
        $giftList->setUser($owner);

        $reservedWish = new Wish();
        $reservedWish->setReservedAt(new \DateTimeImmutable());
        $reservedWish->setReservedBy($reserver);

        $shareLink = new ShareLink();
        $shareLink->setList($giftList);

        $shareLinkRepository = $this->createStub(ShareLinkRepository::class);
        $shareLinkRepository->method('findOneByToken')->willReturn($shareLink);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('countByList')->willReturn(1);
        $wishRepository->method('findPaginatedByList')->willReturn([$reservedWish]);

        $followedListRepository = $this->createStub(FollowedListRepository::class);
        $followedListRepository->method('findOneByUserAndList')->willReturn(null);

        $service = new ShareLinkService(
            $shareLinkRepository,
            $wishRepository,
            $followedListRepository,
            $this->createStub(EntityManagerInterface::class),
            new ShareTokenGenerator()
        );

        $reserverView = $service->getPublicView('share-xxx', $reserver, 1, 20);
        $this->assertTrue($reserverView['wishes'][0]['reservedByMe']);

        $otherVisitor = new User();
        $this->setEntityId($otherVisitor, 3);
        $thirdPartyView = $service->getPublicView('share-xxx', $otherVisitor, 1, 20);
        $this->assertFalse($thirdPartyView['wishes'][0]['reservedByMe']);
    }

    private function setEntityId(object $entity, int $id): void
    {
        $reflection = new \ReflectionProperty($entity, 'id');
        $reflection->setValue($entity, $id);
    }
}
