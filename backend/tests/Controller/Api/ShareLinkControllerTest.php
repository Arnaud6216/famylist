<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Entity\GiftList;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ShareLinkControllerTest extends WebTestCase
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

    public function testGenerateShareLinkCreatesTokenForOwner(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $this->client->loginUser($arnaud);

        $this->client->request('POST', '/api/lists/'.$list->getId().'/share');

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{shareLink: array{token: string, createdAt: string}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertMatchesRegularExpression('/^share-[0-9a-f]{32}$/', $data['shareLink']['token']);
        $this->assertArrayHasKey('createdAt', $data['shareLink']);
    }

    public function testGenerateShareLinkIsIdempotent(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $this->client->loginUser($arnaud);

        $this->client->request('POST', '/api/lists/'.$list->getId().'/share');
        /** @var array{shareLink: array{token: string}} $first */
        $first = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->client->request('POST', '/api/lists/'.$list->getId().'/share');
        /** @var array{shareLink: array{token: string}} $second */
        $second = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame($first['shareLink']['token'], $second['shareLink']['token']);
        $this->assertSame(
            1,
            (int) $this->entityManager->getConnection()->fetchOne(
                'SELECT COUNT(*) FROM share_links WHERE list_id = :id',
                ['id' => $list->getId()]
            )
        );
    }

    public function testGenerateShareLinkRejectsNonOwner(): void
    {
        $arnaud = $this->createTestUser('arnaud@famylist.fr', 'Arnaud');
        $intrus = $this->createTestUser('intrus@famylist.fr', 'Intrus');
        $list = $this->createTestList($arnaud);

        $this->client->loginUser($intrus);
        $this->client->request('POST', '/api/lists/'.$list->getId().'/share');

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());
    }

    public function testGenerateShareLinkRejectsAnonymous(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);

        $this->client->request('POST', '/api/lists/'.$list->getId().'/share');

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());
    }

    public function testGenerateShareLinkReturns404ForUnknownList(): void
    {
        $arnaud = $this->createTestUser();
        $this->client->loginUser($arnaud);

        $this->client->request('POST', '/api/lists/999999/share');

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->client->getResponse()->getStatusCode());
    }

    public function testDeletingListCascadesToShareLink(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud);
        $listId = $list->getId();
        $this->client->loginUser($arnaud);

        $this->client->request('POST', '/api/lists/'.$listId.'/share');
        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $this->client->request('DELETE', '/api/lists/'.$listId);
        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $this->assertSame(
            0,
            (int) $this->entityManager->getConnection()->fetchOne(
                'SELECT COUNT(*) FROM share_links WHERE list_id = :id',
                ['id' => $listId]
            )
        );
    }
}
