<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Entity\GiftList;
use App\Entity\ShareLink;
use App\Entity\User;
use App\Entity\Wish;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class FollowedListControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private UserPasswordHasherInterface $passwordHasher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager = $em;

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->passwordHasher = $hasher;

        $this->entityManager->getConnection()->executeStatement('TRUNCATE TABLE wishes, share_links, followed_lists, lists, users RESTART IDENTITY CASCADE');
    }

    private function createTestUser(string $email = 'arnaud@famylist.fr', string $firstName = 'Arnaud', string $lastName = 'Guevaer'): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setFirstName($firstName);
        $user->setLastName($lastName);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'Password123!'));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createTestList(User $owner, string $title = 'Noël 2026'): GiftList
    {
        $list = new GiftList();
        $list->setTitle($title);
        $list->setUser($owner);

        $this->entityManager->persist($list);
        $this->entityManager->flush();

        return $list;
    }

    private function createShareLink(GiftList $list, string $token = 'share-abcdef0123456789abcdef0123456789'): ShareLink
    {
        $shareLink = new ShareLink();
        $shareLink->setToken($token);
        $shareLink->setList($list);

        $this->entityManager->persist($shareLink);
        $this->entityManager->flush();

        return $shareLink;
    }

    private function createTestWish(GiftList $giftList, string $title = 'Livre SF'): Wish
    {
        $wish = new Wish();
        $wish->setGiftList($giftList);
        $wish->setTitle($title);

        $this->entityManager->persist($wish);
        $this->entityManager->flush();

        return $wish;
    }

    public function testFollowSucceedsForNonOwner(): void
    {
        $arnaud = $this->createTestUser();
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);
        $this->createTestWish($list);

        $this->client->loginUser($lysiane);
        $this->client->request('POST', '/api/followed-lists/'.$shareLink->getToken());

        $this->assertSame(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        /** @var array{followedList: array{title: string, ownerLastName: string, wishCount: int, token: string}} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Noël 2026', $data['followedList']['title']);
        $this->assertSame('Guevaer', $data['followedList']['ownerLastName']);
        $this->assertSame(1, $data['followedList']['wishCount']);
        $this->assertSame($shareLink->getToken(), $data['followedList']['token']);
    }

    public function testFollowIsIdempotentOnASecondCall(): void
    {
        $arnaud = $this->createTestUser();
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);

        $this->client->loginUser($lysiane);
        $this->client->request('POST', '/api/followed-lists/'.$shareLink->getToken());
        $this->assertSame(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/api/followed-lists/'.$shareLink->getToken());
        $this->assertSame(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        $this->client->request('GET', '/api/followed-lists');
        /** @var array{followedLists: list<array<string, mixed>>} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $data['followedLists']);
    }

    public function testFollowRejectsTheListOwner(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);

        $this->client->loginUser($arnaud);
        $this->client->request('POST', '/api/followed-lists/'.$shareLink->getToken());

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());
    }

    public function testFollowReturnsNotFoundForUnknownToken(): void
    {
        $arnaud = $this->createTestUser();
        $this->client->loginUser($arnaud);

        $this->client->request('POST', '/api/followed-lists/share-doesnotexist00000000000000000');

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }

    public function testIndexReturnsOnlyTheFollowedListsOfTheCurrentUser(): void
    {
        $arnaud = $this->createTestUser();
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $arnaudsList = $this->createTestList($arnaud, "Liste d'Arnaud");
        $arnaudsShareLink = $this->createShareLink($arnaudsList);
        $bryansList = $this->createTestList($bryan, 'Liste de Bryan');
        $this->createShareLink($bryansList, 'share-bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb');

        $this->client->loginUser($lysiane);
        $this->client->request('POST', '/api/followed-lists/'.$arnaudsShareLink->getToken());
        $this->assertSame(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        $this->client->request('GET', '/api/followed-lists');

        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());
        /** @var array{followedLists: list<array{title: string}>} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $data['followedLists']);
        $this->assertSame("Liste d'Arnaud", $data['followedLists'][0]['title']);
    }

    public function testUnfollowRemovesTheEntry(): void
    {
        $arnaud = $this->createTestUser();
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);

        $this->client->loginUser($lysiane);
        $this->client->request('POST', '/api/followed-lists/'.$shareLink->getToken());
        $this->assertSame(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        $this->client->request('DELETE', '/api/followed-lists/'.$shareLink->getToken());
        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $this->client->request('GET', '/api/followed-lists');
        /** @var array{followedLists: list<array<string, mixed>>} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(0, $data['followedLists']);
    }

    public function testUnfollowReturnsNotFoundWhenNotCurrentlyFollowing(): void
    {
        $arnaud = $this->createTestUser();
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);

        $this->client->loginUser($lysiane);
        $this->client->request('DELETE', '/api/followed-lists/'.$shareLink->getToken());

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }

    public function testUnfollowingDoesNotDeleteTheListOrAffectReservations(): void
    {
        // RG-FOLLOW-03 : le désabonnement n'a aucun impact sur la liste d'origine ni ses
        // réservations, seule l'association de suivi disparaît.
        $arnaud = $this->createTestUser();
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);
        $wish = $this->createTestWish($list);
        $wish->setReservedAt(new \DateTimeImmutable());
        $wish->setReservedBy($lysiane);
        $this->entityManager->flush();

        $this->client->loginUser($lysiane);
        $this->client->request('POST', '/api/followed-lists/'.$shareLink->getToken());
        $this->client->request('DELETE', '/api/followed-lists/'.$shareLink->getToken());
        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $persistedWish = $this->entityManager->getRepository(Wish::class)->find($wish->getId());
        $this->assertNotNull($persistedWish->getReservedAt());
        $this->assertSame($lysiane->getId(), $persistedWish->getReservedBy()?->getId());
        $this->assertNotNull($this->entityManager->getRepository(GiftList::class)->find($list->getId()));
    }

    public function testAnonymousUserIsRejectedWithUnauthorized(): void
    {
        $this->client->request('GET', '/api/followed-lists');
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/api/followed-lists/share-xxx');
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());

        $this->client->request('DELETE', '/api/followed-lists/share-xxx');
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());
    }
}
