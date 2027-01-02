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

class SharedListControllerTest extends WebTestCase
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

    private function createTestUser(string $email = 'arnaud@famylist.fr', string $firstName = 'Arnaud'): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setFirstName($firstName);
        $user->setLastName('Guevaer');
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

    private function createTestWish(
        GiftList $giftList,
        string $title = 'Livre SF',
        ?User $reservedBy = null,
    ): Wish {
        $wish = new Wish();
        $wish->setGiftList($giftList);
        $wish->setTitle($title);
        $wish->setPrice('25.00');

        if (null !== $reservedBy) {
            $wish->setReservedAt(new \DateTimeImmutable());
            $wish->setReservedBy($reservedBy);
        }

        $this->entityManager->persist($wish);
        $this->entityManager->flush();

        return $wish;
    }

    public function testAnonymousVisitorSeesListAndWishesWithoutReservationDetails(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $list = $this->createTestList($arnaud, 'Noël 2026');
        $shareLink = $this->createShareLink($list);
        $this->createTestWish($list, 'Écharpe en laine');
        $this->createTestWish($list, 'Livre SF', $bryan);

        $this->client->request('GET', '/api/shared-lists/'.$shareLink->getToken());

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $content = (string) $response->getContent();
        /**
         * @var array{
         *     isOwner: bool,
         *     isFollowing: bool,
         *     list: array{title: string},
         *     wishes: list<array{title: string, reserved: bool, reservedByMe: bool}>
         * } $data
         */
        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        $this->assertFalse($data['isOwner']);
        $this->assertFalse($data['isFollowing']);
        $this->assertSame('Noël 2026', $data['list']['title']);
        $this->assertCount(2, $data['wishes']);

        $reservedWish = current(array_filter($data['wishes'], static fn (array $w) => 'Livre SF' === $w['title']));
        $availableWish = current(array_filter($data['wishes'], static fn (array $w) => 'Écharpe en laine' === $w['title']));

        $this->assertTrue($reservedWish['reserved']);
        $this->assertFalse($reservedWish['reservedByMe']);
        $this->assertFalse($availableWish['reserved']);
        $this->assertFalse($availableWish['reservedByMe']);

        // Anonymat strict (RG-CONSULT-03) : aucune trace de qui/quand a réservé. La clé JSON
        // "reservedBy" (identité du réservant) reste absente ; seule "reservedByMe" (RG-RESERV-06,
        // booléen scopé au visiteur courant, ici false puisqu'il s'agit d'un visiteur anonyme/tiers
        // et non de Bryan) est exposée, d'où la recherche de la clé exacte entre guillemets.
        $this->assertStringNotContainsString('reservedAt', $content);
        $this->assertStringNotContainsString('"reservedBy"', $content);
        $this->assertStringNotContainsString('bryan@famylist.fr', $content);
    }

    public function testOwnerViewingOwnShareLinkNeverSeesReservedFlag(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);
        $this->createTestWish($list, 'Livre SF', $bryan);

        $this->client->loginUser($arnaud);
        $this->client->request('GET', '/api/shared-lists/'.$shareLink->getToken());

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{isOwner: bool, isFollowing: bool, wishes: list<array{reserved: bool, reservedByMe: bool}>} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertTrue($data['isOwner']);
        $this->assertFalse($data['isFollowing']);
        $this->assertFalse($data['wishes'][0]['reserved']);
        $this->assertFalse($data['wishes'][0]['reservedByMe']);
    }

    public function testAuthenticatedThirdPartySeesNeutralBadgeWithoutIdentity(): void
    {
        $arnaud = $this->createTestUser('arnaud@famylist.fr', 'Arnaud');
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);
        $this->createTestWish($list, 'Livre SF', $bryan);

        $this->client->loginUser($lysiane);
        $this->client->request('GET', '/api/shared-lists/'.$shareLink->getToken());

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $content = (string) $response->getContent();
        /** @var array{isOwner: bool, isFollowing: bool, wishes: list<array{reserved: bool, reservedByMe: bool}>} $data */
        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        $this->assertFalse($data['isOwner']);
        $this->assertFalse($data['isFollowing']);
        $this->assertTrue($data['wishes'][0]['reserved']);
        // Lysiane consulte la réservation de Bryan : badge neutre, jamais "réservé par elle".
        $this->assertFalse($data['wishes'][0]['reservedByMe']);
        $this->assertStringNotContainsString('bryan@famylist.fr', $content);
    }

    public function testReserverSeesReservedByMeOnRevisit(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);
        $this->createTestWish($list, 'Livre SF', $bryan);

        $this->client->loginUser($bryan);
        $this->client->request('GET', '/api/shared-lists/'.$shareLink->getToken());

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{isOwner: bool, isFollowing: bool, wishes: list<array{reserved: bool, reservedByMe: bool}>} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertFalse($data['isOwner']);
        // Réserver un souhait ne fait pas suivre la liste : ce sont deux actions distinctes (#16).
        $this->assertFalse($data['isFollowing']);
        $this->assertTrue($data['wishes'][0]['reserved']);
        $this->assertTrue($data['wishes'][0]['reservedByMe']);
    }

    public function testFollowerSeesIsFollowingTrueOnRevisit(): void
    {
        $arnaud = $this->createTestUser();
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);

        $this->client->loginUser($lysiane);
        $this->client->request('POST', '/api/followed-lists/'.$shareLink->getToken());
        $this->assertSame(Response::HTTP_CREATED, $this->client->getResponse()->getStatusCode());

        $this->client->request('GET', '/api/shared-lists/'.$shareLink->getToken());

        /** @var array{isFollowing: bool} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($data['isFollowing']);
    }

    public function testUnknownTokenReturns404(): void
    {
        $this->client->request('GET', '/api/shared-lists/share-doesnotexist00000000000000000');

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }

    public function testPaginationReturnsExpectedMetadata(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);

        for ($i = 1; $i <= 3; ++$i) {
            $this->createTestWish($list, 'Souhait '.$i);
        }

        $this->client->request('GET', '/api/shared-lists/'.$shareLink->getToken().'?page=1&limit=2');

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{wishes: list<array<string, mixed>>, pagination: array{page: int, limit: int, total: int, totalPages: int}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertCount(2, $data['wishes']);
        $this->assertSame(3, $data['pagination']['total']);
        $this->assertSame(2, $data['pagination']['totalPages']);
    }
}
