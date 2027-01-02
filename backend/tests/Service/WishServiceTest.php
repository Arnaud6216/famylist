<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\User;
use App\Entity\Wish;
use App\Repository\WishRepository;
use App\Service\TextSanitizer;
use App\Service\WishService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class WishServiceTest extends TestCase
{
    private function setEntityId(object $entity, int $id): void
    {
        $reflection = new \ReflectionProperty($entity, 'id');
        $reflection->setAccessible(true);
        $reflection->setValue($entity, $id);
    }

    public function testReserveSucceedsAndRefreshesTheEntity(): void
    {
        $wish = new Wish();
        $this->setEntityId($wish, 42);
        $user = new User();
        $this->setEntityId($user, 7);

        $wishRepository = $this->createMock(WishRepository::class);
        $wishRepository->expects($this->once())->method('reserveIfAvailable')->with(42, 7)->willReturn(true);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('refresh')->with($wish);

        $service = new WishService($wishRepository, $entityManager, $this->createStub(TextSanitizer::class));

        $this->assertTrue($service->reserve($wish, $user));
    }

    public function testReserveReturnsFalseWithoutRefreshingWhenAlreadyReserved(): void
    {
        $wish = new Wish();
        $this->setEntityId($wish, 42);
        $user = new User();
        $this->setEntityId($user, 7);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('reserveIfAvailable')->willReturn(false);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('refresh');

        $service = new WishService($wishRepository, $entityManager, $this->createStub(TextSanitizer::class));

        $this->assertFalse($service->reserve($wish, $user));
    }

    public function testCancelReservationSucceedsAndRefreshesTheEntity(): void
    {
        $wish = new Wish();
        $this->setEntityId($wish, 42);
        $user = new User();
        $this->setEntityId($user, 7);

        $wishRepository = $this->createMock(WishRepository::class);
        $wishRepository->expects($this->once())->method('cancelReservationIfReservedBy')->with(42, 7)->willReturn(true);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('refresh')->with($wish);

        $service = new WishService($wishRepository, $entityManager, $this->createStub(TextSanitizer::class));

        $this->assertTrue($service->cancelReservation($wish, $user));
    }

    public function testCancelReservationReturnsFalseWithoutRefreshingWhenAlreadyCancelled(): void
    {
        $wish = new Wish();
        $this->setEntityId($wish, 42);
        $user = new User();
        $this->setEntityId($user, 7);

        $wishRepository = $this->createStub(WishRepository::class);
        $wishRepository->method('cancelReservationIfReservedBy')->willReturn(false);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('refresh');

        $service = new WishService($wishRepository, $entityManager, $this->createStub(TextSanitizer::class));

        $this->assertFalse($service->cancelReservation($wish, $user));
    }
}
