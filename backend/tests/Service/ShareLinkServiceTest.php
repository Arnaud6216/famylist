<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\GiftList;
use App\Entity\ShareLink;
use App\Entity\User;
use App\Entity\Wish;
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

        $service = new ShareLinkService($repository, $this->createStub(WishRepository::class), $entityManager, new ShareTokenGenerator());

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

        $service = new ShareLinkService($repository, $this->createStub(WishRepository::class), $entityManager, new ShareTokenGenerator());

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

        $service = new ShareLinkService($repository, $this->createStub(WishRepository::class), $entityManager, new ShareTokenGenerator());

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

        $service = new ShareLinkService(
            $shareLinkRepository,
            $wishRepository,
            $this->createStub(EntityManagerInterface::class),
            new ShareTokenGenerator()
        );

        $view = $service->getPublicView('share-xxx', $owner, 1, 20);

        $this->assertFalse($view['wishes'][0]['reserved']);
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

        $service = new ShareLinkService(
            $shareLinkRepository,
            $wishRepository,
            $this->createStub(EntityManagerInterface::class),
            new ShareTokenGenerator()
        );

        $this->assertTrue($service->getPublicView('share-xxx', $visitor, 1, 20)['wishes'][0]['reserved']);
        $this->assertTrue($service->getPublicView('share-xxx', null, 1, 20)['wishes'][0]['reserved']);
    }

    private function setEntityId(object $entity, int $id): void
    {
        $reflection = new \ReflectionProperty($entity, 'id');
        $reflection->setValue($entity, $id);
    }
}
