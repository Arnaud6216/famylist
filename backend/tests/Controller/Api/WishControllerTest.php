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

class WishControllerTest extends WebTestCase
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

        $this->entityManager->getConnection()->executeStatement('TRUNCATE TABLE wishes, share_links, lists, users RESTART IDENTITY CASCADE');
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

    private function createTestWish(GiftList $giftList, string $title = 'Livre SF', ?string $price = '25.00'): Wish
    {
        $wish = new Wish();
        $wish->setGiftList($giftList);
        $wish->setTitle($title);
        $wish->setPrice($price);

        $this->entityManager->persist($wish);
        $this->entityManager->flush();

        return $wish;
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

    public function testCreateWishWithAllFieldsSucceeds(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $this->client->loginUser($arnaud);

        $this->client->request(
            'POST',
            '/api/lists/'.$list->getId().'/wishes',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => 'Livre SF',
                'comment' => 'Édition reliée',
                'price' => 25.00,
                'websiteUrl' => 'https://example.com/livre-sf',
                'pictureUrl' => 'https://example.com/livre-sf.jpg',
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());

        /** @var array{message: string, wish: array{id: int, title: string, comment: ?string, price: ?string, websiteUrl: ?string, pictureUrl: ?string}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Souhait ajouté avec succès.', $data['message']);
        $this->assertSame('Livre SF', $data['wish']['title']);
        $this->assertSame('Édition reliée', $data['wish']['comment']);
        $this->assertSame('25.00', $data['wish']['price']);
        $this->assertSame('https://example.com/livre-sf', $data['wish']['websiteUrl']);
        $this->assertSame('https://example.com/livre-sf.jpg', $data['wish']['pictureUrl']);
        $this->assertArrayNotHasKey('reservedAt', $data['wish']);
        $this->assertArrayNotHasKey('reservedBy', $data['wish']);
    }

    public function testCreateMinimalWishWithTitleOnlySucceeds(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $this->client->loginUser($arnaud);

        $this->client->request(
            'POST',
            '/api/lists/'.$list->getId().'/wishes',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => 'Écharpe en laine',
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());

        /** @var array{wish: array{title: string, comment: ?string, price: ?string, websiteUrl: ?string, pictureUrl: ?string}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Écharpe en laine', $data['wish']['title']);
        $this->assertNull($data['wish']['comment']);
        $this->assertNull($data['wish']['price']);
        $this->assertNull($data['wish']['websiteUrl']);
        $this->assertNull($data['wish']['pictureUrl']);
    }

    public function testCreateWishRejectsNegativePriceWithExactMessage(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $this->client->loginUser($arnaud);

        $this->client->request(
            'POST',
            '/api/lists/'.$list->getId().'/wishes',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => 'Article invalide',
                'price' => -15,
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());

        /** @var array{errors: array{price: list<string>}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Le prix doit être positif ou nul.', $data['errors']['price'][0]);
    }

    public function testCreateWishRejectsInvalidTitleAndUnsafeUrls(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $this->client->loginUser($arnaud);

        $this->client->request(
            'POST',
            '/api/lists/'.$list->getId().'/wishes',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => ' ',
                'websiteUrl' => 'javascript:alert(1)',
                'pictureUrl' => 'pas-une-url',
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());

        /** @var array{errors: array<string, list<string>>} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('title', $data['errors']);
        $this->assertArrayHasKey('websiteUrl', $data['errors']);
        $this->assertArrayHasKey('pictureUrl', $data['errors']);
    }

    public function testCreateWishSanitizesXssPayloadsAndPreservesQueryStrings(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $this->client->loginUser($arnaud);

        $this->client->request(
            'POST',
            '/api/lists/'.$list->getId().'/wishes',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => '<script>alert("xss")</script><b>Livre SF</b> & BD',
                'comment' => '<img src=x onerror=alert(1)>Édition & reliée',
                'websiteUrl' => 'https://example.com/item?a=1&region=fr<script>alert(1)</script>',
                'pictureUrl' => 'https://cdn.example.com/img?w=400&copy=1<b></b>',
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());

        /** @var array{wish: array{title: string, comment: ?string, websiteUrl: ?string, pictureUrl: ?string}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Livre SF & BD', $data['wish']['title']);
        $this->assertSame('Édition & reliée', $data['wish']['comment']);
        $this->assertSame('https://example.com/item?a=1&region=fr', $data['wish']['websiteUrl']);
        $this->assertSame('https://cdn.example.com/img?w=400&copy=1', $data['wish']['pictureUrl']);
    }

    public function testIndexReturnsPaginatedWishesForOwner(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $this->createTestWish($list, 'Souhait 1');
        $this->createTestWish($list, 'Souhait 2');
        $this->createTestWish($list, 'Souhait 3');
        $this->client->loginUser($arnaud);

        $this->client->request('GET', '/api/lists/'.$list->getId().'/wishes?page=2&limit=2');

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{wishes: list<array{title: string}>, pagination: array{page: int, limit: int, total: int, totalPages: int}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $data['wishes']);
        $this->assertSame('Souhait 1', $data['wishes'][0]['title']);
        $this->assertSame([
            'page' => 2,
            'limit' => 2,
            'total' => 3,
            'totalPages' => 2,
        ], $data['pagination']);
    }

    public function testUpdateWishPutAndPatchSucceed(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list, 'Livre SF', '20.00');
        $this->client->loginUser($arnaud);

        $this->client->request(
            'PUT',
            '/api/wishes/'.$wish->getId(),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => 'Roman SF',
                'comment' => 'Grand format',
                'price' => 29.90,
                'websiteUrl' => 'https://example.com/roman',
                'pictureUrl' => null,
            ], JSON_THROW_ON_ERROR)
        );

        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $this->client->request(
            'PATCH',
            '/api/wishes/'.$wish->getId(),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'price' => 34.50,
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{wish: array{title: string, comment: ?string, price: ?string}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Roman SF', $data['wish']['title']);
        $this->assertSame('Grand format', $data['wish']['comment']);
        $this->assertSame('34.50', $data['wish']['price']);
    }

    public function testDeleteWishSucceeds(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);
        $wishId = $wish->getId();
        $this->client->loginUser($arnaud);

        $this->client->request('DELETE', '/api/wishes/'.$wishId);
        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $this->assertNull($this->entityManager->getRepository(Wish::class)->find($wishId));
    }

    public function testVotersBlockThirdPartyAccessOnListAndWishes(): void
    {
        $arnaud = $this->createTestUser('arnaud@famylist.fr', 'Arnaud');
        $intrus = $this->createTestUser('intrus@famylist.fr', 'Intrus');
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);

        $this->client->loginUser($intrus);

        $this->client->request('GET', '/api/lists/'.$list->getId().'/wishes');
        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());

        $this->client->request(
            'POST',
            '/api/lists/'.$list->getId().'/wishes',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['title' => 'Intrusion'], JSON_THROW_ON_ERROR)
        );
        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());

        $this->client->request(
            'PUT',
            '/api/wishes/'.$wish->getId(),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['title' => 'Modifié'], JSON_THROW_ON_ERROR)
        );
        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());

        $this->client->request('DELETE', '/api/wishes/'.$wish->getId());
        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());
    }

    public function testAnonymousUserIsRejectedWithUnauthorized(): void
    {
        $this->client->request('GET', '/api/lists/1/wishes');
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());

        $this->client->request('DELETE', '/api/wishes/1');
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/api/shared-lists/share-xxx/wishes/1/reserve');
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());

        $this->client->request('DELETE', '/api/shared-lists/share-xxx/wishes/1/reserve');
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());
    }

    public function testReserveWishSucceedsForNonOwner(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);
        $shareLink = $this->createShareLink($list);

        $this->client->loginUser($bryan);
        $this->client->request('POST', '/api/shared-lists/'.$shareLink->getToken().'/wishes/'.$wish->getId().'/reserve');

        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        /** @var array{wish: array{reserved: bool, reservedByMe: bool}} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($data['wish']['reserved']);
        $this->assertTrue($data['wish']['reservedByMe']);

        $this->entityManager->clear();
        $persistedWish = $this->entityManager->getRepository(Wish::class)->find($wish->getId());
        $this->assertNotNull($persistedWish->getReservedAt());
        $this->assertSame($bryan->getId(), $persistedWish->getReservedBy()?->getId());
    }

    public function testReserveWishForbiddenForOwner(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);
        $shareLink = $this->createShareLink($list);

        $this->client->loginUser($arnaud);
        $this->client->request('POST', '/api/shared-lists/'.$shareLink->getToken().'/wishes/'.$wish->getId().'/reserve');

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $persistedWish = $this->entityManager->getRepository(Wish::class)->find($wish->getId());
        $this->assertNull($persistedWish->getReservedAt());
    }

    public function testReserveWishReturnsConflictWhenAlreadyReserved(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);
        $shareLink = $this->createShareLink($list);

        $wish->setReservedAt(new \DateTimeImmutable());
        $wish->setReservedBy($bryan);
        $this->entityManager->flush();

        $this->client->loginUser($lysiane);
        $this->client->request('POST', '/api/shared-lists/'.$shareLink->getToken().'/wishes/'.$wish->getId().'/reserve');

        $this->assertSame(Response::HTTP_CONFLICT, $this->client->getResponse()->getStatusCode());

        /** @var array{message: string} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame("Ce cadeau vient tout juste d'être réservé par un autre proche.", $data['message']);

        $this->entityManager->clear();
        $persistedWish = $this->entityManager->getRepository(Wish::class)->find($wish->getId());
        // Toujours réservé par Bryan : la tentative de Lysiane n'a pas écrasé la réservation existante.
        $this->assertSame($bryan->getId(), $persistedWish->getReservedBy()?->getId());
    }

    public function testReserveWishReturnsNotFoundForUnknownWish(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);
        $this->client->loginUser($arnaud);

        $this->client->request('POST', '/api/shared-lists/'.$shareLink->getToken().'/wishes/999999/reserve');

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }

    public function testReserveWishReturnsNotFoundForUnknownShareToken(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);

        $this->client->loginUser($bryan);
        $this->client->request('POST', '/api/shared-lists/share-doesnotexist00000000000000000/wishes/'.$wish->getId().'/reserve');

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }

    public function testReserveWishIsRejectedWhenTokenDoesNotBelongToTheWishsList(): void
    {
        // RG-RESERV : le jeton de partage utilisé doit correspondre à la liste du souhait visé,
        // sinon un utilisateur authentifié pourrait réserver n'importe quel souhait du système en
        // devinant son identifiant séquentiel, sans jamais avoir reçu le lien de cette liste.
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');

        $arnaudsList = $this->createTestList($arnaud, 'Liste d\'Arnaud');
        $arnaudsWish = $this->createTestWish($arnaudsList);

        $bryansList = $this->createTestList($bryan, 'Liste de Bryan');
        $bryansShareLink = $this->createShareLink($bryansList, 'share-bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb');

        $this->client->loginUser($lysiane);
        $this->client->request(
            'POST',
            '/api/shared-lists/'.$bryansShareLink->getToken().'/wishes/'.$arnaudsWish->getId().'/reserve'
        );

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $persistedWish = $this->entityManager->getRepository(Wish::class)->find($arnaudsWish->getId());
        $this->assertNull($persistedWish->getReservedAt());
    }

    public function testCancelReservationSucceedsForReserver(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);
        $shareLink = $this->createShareLink($list);

        $wish->setReservedAt(new \DateTimeImmutable());
        $wish->setReservedBy($bryan);
        $this->entityManager->flush();

        $this->client->loginUser($bryan);
        $this->client->request('DELETE', '/api/shared-lists/'.$shareLink->getToken().'/wishes/'.$wish->getId().'/reserve');

        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        /** @var array{wish: array{reserved: bool, reservedByMe: bool}} $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertFalse($data['wish']['reserved']);
        $this->assertFalse($data['wish']['reservedByMe']);

        $this->entityManager->clear();
        $persistedWish = $this->entityManager->getRepository(Wish::class)->find($wish->getId());
        $this->assertNull($persistedWish->getReservedAt());
        $this->assertNull($persistedWish->getReservedBy());
    }

    public function testCancelReservationForbiddenForThirdParty(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $lysiane = $this->createTestUser('lysiane@famylist.fr', 'Lysiane');
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);
        $shareLink = $this->createShareLink($list);

        $wish->setReservedAt(new \DateTimeImmutable());
        $wish->setReservedBy($bryan);
        $this->entityManager->flush();

        $this->client->loginUser($lysiane);
        $this->client->request('DELETE', '/api/shared-lists/'.$shareLink->getToken().'/wishes/'.$wish->getId().'/reserve');

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $persistedWish = $this->entityManager->getRepository(Wish::class)->find($wish->getId());
        $this->assertSame($bryan->getId(), $persistedWish->getReservedBy()?->getId());
    }

    public function testCancelReservationForbiddenForListOwner(): void
    {
        // RG-CANCEL-01 : le propriétaire de la liste n'est pas le réservant, il ne peut donc pas
        // annuler cette réservation à sa place.
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);
        $shareLink = $this->createShareLink($list);

        $wish->setReservedAt(new \DateTimeImmutable());
        $wish->setReservedBy($bryan);
        $this->entityManager->flush();

        $this->client->loginUser($arnaud);
        $this->client->request('DELETE', '/api/shared-lists/'.$shareLink->getToken().'/wishes/'.$wish->getId().'/reserve');

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $persistedWish = $this->entityManager->getRepository(Wish::class)->find($wish->getId());
        $this->assertSame($bryan->getId(), $persistedWish->getReservedBy()?->getId());
    }

    public function testCancelReservationForbiddenWhenWishIsNotReserved(): void
    {
        // Souhait jamais réservé : reservedBy est NULL, donc WishVoter::CANCEL_RESERVATION
        // refuse l'accès avant même d'atteindre le repository (RG-CANCEL-01).
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);
        $shareLink = $this->createShareLink($list);

        $this->client->loginUser($bryan);
        $this->client->request('DELETE', '/api/shared-lists/'.$shareLink->getToken().'/wishes/'.$wish->getId().'/reserve');

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());
    }

    public function testCancelReservationReturnsNotFoundForUnknownWish(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $shareLink = $this->createShareLink($list);
        $this->client->loginUser($arnaud);

        $this->client->request('DELETE', '/api/shared-lists/'.$shareLink->getToken().'/wishes/999999/reserve');

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }

    public function testCancelReservationReturnsNotFoundForUnknownShareToken(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list);

        $wish->setReservedAt(new \DateTimeImmutable());
        $wish->setReservedBy($bryan);
        $this->entityManager->flush();

        $this->client->loginUser($bryan);
        $this->client->request('DELETE', '/api/shared-lists/share-doesnotexist00000000000000000/wishes/'.$wish->getId().'/reserve');

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }

    public function testCancelReservationIsRejectedWhenTokenDoesNotBelongToTheWishsList(): void
    {
        $arnaud = $this->createTestUser();
        $bryan = $this->createTestUser('bryan@famylist.fr', 'Bryan');

        $arnaudsList = $this->createTestList($arnaud, 'Liste d\'Arnaud');
        $arnaudsWish = $this->createTestWish($arnaudsList);
        $arnaudsWish->setReservedAt(new \DateTimeImmutable());
        $arnaudsWish->setReservedBy($bryan);
        $this->entityManager->flush();

        $bryansList = $this->createTestList($bryan, 'Liste de Bryan');
        $bryansShareLink = $this->createShareLink($bryansList, 'share-bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb');

        $this->client->loginUser($bryan);
        $this->client->request(
            'DELETE',
            '/api/shared-lists/'.$bryansShareLink->getToken().'/wishes/'.$arnaudsWish->getId().'/reserve'
        );

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $persistedWish = $this->entityManager->getRepository(Wish::class)->find($arnaudsWish->getId());
        $this->assertSame($bryan->getId(), $persistedWish->getReservedBy()?->getId());
    }

    public function testDeletingListCascadesToWishes(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $wish = $this->createTestWish($list, 'Cadeau supprimé en cascade');
        $wishId = $wish->getId();

        $this->client->loginUser($arnaud);
        $this->client->request('DELETE', '/api/lists/'.$list->getId());
        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $this->assertNull($this->entityManager->getRepository(Wish::class)->find($wishId));
    }
}
