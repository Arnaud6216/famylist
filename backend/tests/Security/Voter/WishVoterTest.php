<?php

declare(strict_types=1);

namespace App\Tests\Security\Voter;

use App\Entity\GiftList;
use App\Entity\User;
use App\Entity\Wish;
use App\Security\Voter\WishVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class WishVoterTest extends TestCase
{
    private static int $nextUserId = 1;

    private function createUser(): User
    {
        $user = new User();
        $reflection = new \ReflectionProperty($user, 'id');
        $reflection->setAccessible(true);
        $reflection->setValue($user, self::$nextUserId++);

        return $user;
    }

    private function createWishOwnedBy(User $owner): Wish
    {
        $giftList = new GiftList();
        $giftList->setUser($owner);

        $wish = new Wish();
        $wish->setGiftList($giftList);

        return $wish;
    }

    private function createWishReservedBy(User $owner, User $reserver): Wish
    {
        $wish = $this->createWishOwnedBy($owner);
        $wish->setReservedBy($reserver);

        return $wish;
    }

    private function tokenFor(?User $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }

    public function testOwnerCanEditAndDeleteButNotReserveOwnWish(): void
    {
        $owner = $this->createUser();
        $wish = $this->createWishOwnedBy($owner);
        $voter = new WishVoter();
        $token = $this->tokenFor($owner);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $wish, [WishVoter::EDIT]));
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $wish, [WishVoter::DELETE]));
        // RG-RESERV-04 : auto-réservation interdite, même pour le propriétaire de la liste.
        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $wish, [WishVoter::RESERVE]));
    }

    public function testNonOwnerCanReserveButNotEditOrDelete(): void
    {
        $owner = $this->createUser();
        $visitor = $this->createUser();
        $wish = $this->createWishOwnedBy($owner);
        $voter = new WishVoter();
        $token = $this->tokenFor($visitor);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $wish, [WishVoter::RESERVE]));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $wish, [WishVoter::EDIT]));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $wish, [WishVoter::DELETE]));
    }

    public function testAnonymousUserIsDeniedForEveryAttribute(): void
    {
        $owner = $this->createUser();
        $wish = $this->createWishOwnedBy($owner);
        $voter = new WishVoter();
        $token = $this->tokenFor(null);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $wish, [WishVoter::RESERVE]));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $wish, [WishVoter::EDIT]));
    }

    public function testReserverCanCancelTheirOwnReservation(): void
    {
        $owner = $this->createUser();
        $reserver = $this->createUser();
        $wish = $this->createWishReservedBy($owner, $reserver);
        $voter = new WishVoter();
        $token = $this->tokenFor($reserver);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $wish, [WishVoter::CANCEL_RESERVATION]));
    }

    public function testThirdPartyCannotCancelSomeoneElsesReservation(): void
    {
        $owner = $this->createUser();
        $reserver = $this->createUser();
        $thirdParty = $this->createUser();
        $wish = $this->createWishReservedBy($owner, $reserver);
        $voter = new WishVoter();
        $token = $this->tokenFor($thirdParty);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $wish, [WishVoter::CANCEL_RESERVATION]));
    }

    public function testListOwnerCannotCancelAReservationTheyDoNotHold(): void
    {
        // RG-CANCEL-01 : l'annulation est réservée au réservant en personne, même le
        // propriétaire de la liste en est exclu.
        $owner = $this->createUser();
        $reserver = $this->createUser();
        $wish = $this->createWishReservedBy($owner, $reserver);
        $voter = new WishVoter();
        $token = $this->tokenFor($owner);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $wish, [WishVoter::CANCEL_RESERVATION]));
    }

    public function testCancelIsDeniedWhenTheWishIsNotReserved(): void
    {
        $owner = $this->createUser();
        $visitor = $this->createUser();
        $wish = $this->createWishOwnedBy($owner);
        $voter = new WishVoter();
        $token = $this->tokenFor($visitor);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $wish, [WishVoter::CANCEL_RESERVATION]));
    }
}
