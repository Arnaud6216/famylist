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

class GiftListControllerTest extends WebTestCase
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

        $this->entityManager->getConnection()->executeStatement('TRUNCATE TABLE lists, users RESTART IDENTITY CASCADE');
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

    private function createTestList(User $owner, string $title = 'Noël 2026', ?string $description = null): GiftList
    {
        $list = new GiftList();
        $list->setTitle($title);
        $list->setDescription($description);
        $list->setUser($owner);

        $this->entityManager->persist($list);
        $this->entityManager->flush();

        return $list;
    }

    public function testCreateListSuccessfully(): void
    {
        $user = $this->createTestUser();
        $this->client->loginUser($user);

        $this->client->request(
            'POST',
            '/api/lists',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => 'Noël 2026',
                'description' => 'Idées pour la famille',
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());

        /** @var array{message: string, list: array{id: int, title: string, description: ?string, createdAt: string}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Liste créée avec succès.', $data['message']);
        $this->assertSame('Noël 2026', $data['list']['title']);
        $this->assertSame('Idées pour la famille', $data['list']['description']);
        $this->assertArrayNotHasKey('user', $data['list']);
    }

    public function testCreateListRejectsInvalidTitle(): void
    {
        $user = $this->createTestUser();
        $this->client->loginUser($user);

        $this->client->request(
            'POST',
            '/api/lists',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => '   ',
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());

        /** @var array{message: string, errors: array<string, list<string>>} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Données non conformes.', $data['message']);
        $this->assertArrayHasKey('title', $data['errors']);
    }

    public function testIndexReturnsOnlyAuthenticatedUserLists(): void
    {
        $arnaud = $this->createTestUser('arnaud@famylist.fr', 'Arnaud');
        $autre = $this->createTestUser('autre@famylist.fr', 'Autre');

        $this->createTestList($arnaud, 'Noël 2026');
        $this->createTestList($autre, 'Liste secrète');

        $this->client->loginUser($arnaud);
        $this->client->request('GET', '/api/lists');

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{lists: list<array{id: int, title: string}>} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $data['lists']);
        $this->assertSame('Noël 2026', $data['lists'][0]['title']);
    }

    public function testUpdateListByOwnerSucceeds(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud, 'Noël 2026', 'Description initiale');
        $this->client->loginUser($arnaud);

        $this->client->request(
            'PUT',
            '/api/lists/'.$list->getId(),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => 'Noël en Famille',
                'description' => 'Nouvelle description',
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{list: array{title: string, description: ?string}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Noël en Famille', $data['list']['title']);
        $this->assertSame('Nouvelle description', $data['list']['description']);
    }

    public function testPartialPatchListByOwnerPreservesDescription(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud, 'Noël 2026', 'Description conservée');
        $this->client->loginUser($arnaud);

        $this->client->request(
            'PATCH',
            '/api/lists/'.$list->getId(),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => 'Noël 2026 modifié',
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{list: array{title: string, description: ?string}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Noël 2026 modifié', $data['list']['title']);
        $this->assertSame('Description conservée', $data['list']['description']);
    }

    public function testDeleteListByOwnerSucceeds(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud, 'Liste à supprimer');
        $listId = $list->getId();
        $this->client->loginUser($arnaud);

        $this->client->request('DELETE', '/api/lists/'.$listId);

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $this->entityManager->clear();
        $this->assertNull($this->entityManager->getRepository(GiftList::class)->find($listId));
    }

    public function testListVoterBlocksThirdPartyAccess(): void
    {
        $arnaud = $this->createTestUser('arnaud@famylist.fr', 'Arnaud');
        $intrus = $this->createTestUser('intrus@famylist.fr', 'Intrus');
        $list = $this->createTestList($arnaud, 'Noël 2026');

        $this->client->loginUser($intrus);

        // Tentative de consultation
        $this->client->request('GET', '/api/lists/'.$list->getId());
        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());

        // Tentative de modification
        $this->client->request(
            'PUT',
            '/api/lists/'.$list->getId(),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['title' => 'Piraté'], JSON_THROW_ON_ERROR)
        );
        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());

        // Tentative de suppression
        $this->client->request('DELETE', '/api/lists/'.$list->getId());
        $this->assertSame(Response::HTTP_FORBIDDEN, $this->client->getResponse()->getStatusCode());
    }

    public function testAnonymousUserIsRejectedWithUnauthorized(): void
    {
        $this->client->request('GET', '/api/lists');
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());

        $this->client->request(
            'POST',
            '/api/lists',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['title' => 'Test'], JSON_THROW_ON_ERROR)
        );
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->client->getResponse()->getStatusCode());
    }

    public function testCreateListSanitizesHtmlAndXssPayloads(): void
    {
        $user = $this->createTestUser();
        $this->client->loginUser($user);

        $this->client->request(
            'POST',
            '/api/lists',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => '<script>alert("xss")</script><b>Noël</b> & Cadeaux',
                'description' => '<img src=x onerror=alert(1)>Idées pour l\'hiver',
            ], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_CREATED, $response->getStatusCode());

        /** @var array{list: array{title: string, description: ?string}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Noël & Cadeaux', $data['list']['title']);
        $this->assertSame("Idées pour l'hiver", $data['list']['description']);
    }

    public function testPatchWithNullTitleIsRejectedWith422(): void
    {
        $arnaud = $this->createTestUser();
        $list = $this->createTestList($arnaud, 'Noël 2026');
        $this->client->loginUser($arnaud);

        $this->client->request(
            'PATCH',
            '/api/lists/'.$list->getId(),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['title' => null], JSON_THROW_ON_ERROR)
        );

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());

        /** @var array{errors: array<string, list<string>>} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('title', $data['errors']);
    }

    public function testIndexSupportsPagination(): void
    {
        $arnaud = $this->createTestUser();
        $this->createTestList($arnaud, 'Liste 1');
        $this->createTestList($arnaud, 'Liste 2');
        $this->createTestList($arnaud, 'Liste 3');
        $this->client->loginUser($arnaud);

        $this->client->request('GET', '/api/lists?page=2&limit=2');

        $response = $this->client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        /** @var array{lists: list<array{title: string}>, pagination: array{page: int, limit: int, total: int, totalPages: int}} $data */
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $data['lists']);
        $this->assertSame('Liste 1', $data['lists'][0]['title']);
        $this->assertSame([
            'page' => 2,
            'limit' => 2,
            'total' => 3,
            'totalPages' => 2,
        ], $data['pagination']);
    }
}
