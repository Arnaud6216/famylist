<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\FollowedList;
use App\Entity\GiftList;
use App\Entity\ShareLink;
use App\Entity\User;
use App\Exception\CannotFollowOwnListException;
use App\Repository\FollowedListRepository;
use App\Repository\ShareLinkRepository;
use App\Repository\WishRepository;
use App\Service\FollowedListService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class FollowedListServiceTest extends TestCase
{
    private function setEntityId(object $entity, int $id): void
    {
        $reflection = new \ReflectionProperty($entity, 'id');
        $reflection->setValue($entity, $id);
    }

    public function testFollowCreatesANewEntryWhenNotAlreadyFollowing(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);
        $follower = new User();
        $this->setEntityId($follower, 2);
        $follower->setLastName('Dupont');

        $giftList = new GiftList();
        $giftList->setUser($owner);
        $giftList->setTitle('Anniversaire');
        $this->setEntityId($giftList, 42);

        $shareLink = new ShareLink();
        $shareLink->setToken('share-xxx');

        $followedListRepository = $this->createMock(FollowedListRepository::class);
        $followedListRepository->expects($this->once())
            ->method('findOneByUserAndList')
            ->with($follower, $giftList)
            ->willReturn(null);

        $shareLinkRepository = $this->createStub(ShareLinkRepository::class);
        $shareLinkRepository->method('findOneByList')->willReturn($shareLink);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('countByList')->willReturn(3);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist')->with($this->isInstanceOf(FollowedList::class));
        $entityManager->expects($this->once())->method('flush');

        $service = new FollowedListService($followedListRepository, $shareLinkRepository, $wishRepository, $entityManager);

        $view = $service->follow($follower, $giftList);

        $this->assertSame(42, $view['listId']);
        $this->assertSame('Anniversaire', $view['title']);
        $this->assertSame(3, $view['wishCount']);
        $this->assertSame('share-xxx', $view['token']);
    }

    /**
     * Simule la course concurrentielle : la contrainte de clé primaire composite
     * (user_id, list_id) fait échouer le flush, le service doit alors renvoyer l'entrée
     * créée entre-temps par la requête concurrente plutôt que de laisser l'exception remonter.
     */
    public function testFollowRecoversFromConcurrentFollowAttempt(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);
        $follower = new User();
        $this->setEntityId($follower, 2);

        $giftList = new GiftList();
        $giftList->setUser($owner);
        $giftList->setTitle('Anniversaire');

        $concurrentlyCreated = new FollowedList($follower, $giftList);

        $followedListRepository = $this->createMock(FollowedListRepository::class);
        $followedListRepository->expects($this->exactly(2))
            ->method('findOneByUserAndList')
            ->with($follower, $giftList)
            ->willReturnOnConsecutiveCalls(null, $concurrentlyCreated);

        $shareLinkRepository = $this->createStub(ShareLinkRepository::class);
        $shareLinkRepository->method('findOneByList')->willReturn(null);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('countByList')->willReturn(0);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist');
        $entityManager->expects($this->once())
            ->method('flush')
            ->willThrowException($this->createStub(UniqueConstraintViolationException::class));

        $service = new FollowedListService($followedListRepository, $shareLinkRepository, $wishRepository, $entityManager);

        $view = $service->follow($follower, $giftList);

        $this->assertSame('Anniversaire', $view['title']);
    }

    public function testFollowIsIdempotentWhenAlreadyFollowing(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);
        $follower = new User();
        $this->setEntityId($follower, 2);

        $giftList = new GiftList();
        $giftList->setUser($owner);

        $existing = new FollowedList($follower, $giftList);

        $followedListRepository = $this->createStub(FollowedListRepository::class);
        $followedListRepository->method('findOneByUserAndList')->willReturn($existing);

        $shareLinkRepository = $this->createStub(ShareLinkRepository::class);
        $shareLinkRepository->method('findOneByList')->willReturn(null);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('countByList')->willReturn(0);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');

        $service = new FollowedListService($followedListRepository, $shareLinkRepository, $wishRepository, $entityManager);

        $service->follow($follower, $giftList);
    }

    public function testFollowRejectsTheListOwner(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);

        $giftList = new GiftList();
        $giftList->setUser($owner);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');

        $service = new FollowedListService(
            $this->createStub(FollowedListRepository::class),
            $this->createStub(ShareLinkRepository::class),
            $this->createStub(WishRepository::class),
            $entityManager
        );

        $this->expectException(CannotFollowOwnListException::class);
        $service->follow($owner, $giftList);
    }

    public function testUnfollowRemovesTheExistingEntry(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);
        $follower = new User();
        $this->setEntityId($follower, 2);

        $giftList = new GiftList();
        $giftList->setUser($owner);

        $existing = new FollowedList($follower, $giftList);

        $followedListRepository = $this->createStub(FollowedListRepository::class);
        $followedListRepository->method('findOneByUserAndList')->willReturn($existing);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($existing);
        $entityManager->expects($this->once())->method('flush');

        $service = new FollowedListService(
            $followedListRepository,
            $this->createStub(ShareLinkRepository::class),
            $this->createStub(WishRepository::class),
            $entityManager
        );

        $this->assertTrue($service->unfollow($follower, $giftList));
    }

    public function testUnfollowReturnsFalseWhenNotCurrentlyFollowing(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);
        $visitor = new User();
        $this->setEntityId($visitor, 2);

        $giftList = new GiftList();
        $giftList->setUser($owner);

        $followedListRepository = $this->createStub(FollowedListRepository::class);
        $followedListRepository->method('findOneByUserAndList')->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('remove');

        $service = new FollowedListService(
            $followedListRepository,
            $this->createStub(ShareLinkRepository::class),
            $this->createStub(WishRepository::class),
            $entityManager
        );

        $this->assertFalse($service->unfollow($visitor, $giftList));
    }

    public function testGetFollowedListsForUserReturnsOneViewPerEntry(): void
    {
        $owner = new User();
        $this->setEntityId($owner, 1);
        $owner->setLastName('Guevaer');
        $follower = new User();
        $this->setEntityId($follower, 2);

        $giftList = new GiftList();
        $giftList->setUser($owner);
        $giftList->setTitle('Anniversaire');

        $followedList = new FollowedList($follower, $giftList);

        $followedListRepository = $this->createStub(FollowedListRepository::class);
        $followedListRepository->method('findByUser')->willReturn([$followedList]);

        $shareLink = new ShareLink();
        $shareLink->setToken('share-xxx');
        $shareLinkRepository = $this->createStub(ShareLinkRepository::class);
        $shareLinkRepository->method('findOneByList')->willReturn($shareLink);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('countByList')->willReturn(2);

        $service = new FollowedListService(
            $followedListRepository,
            $shareLinkRepository,
            $wishRepository,
            $this->createStub(EntityManagerInterface::class)
        );

        $views = $service->getFollowedListsForUser($follower);

        $this->assertCount(1, $views);
        $this->assertSame('Anniversaire', $views[0]['title']);
        $this->assertSame('Guevaer', $views[0]['ownerLastName']);
        $this->assertSame(2, $views[0]['wishCount']);
        $this->assertSame('share-xxx', $views[0]['token']);
    }
}
