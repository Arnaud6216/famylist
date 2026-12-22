<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ShareLinkRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ShareLinkRepository::class)]
#[ORM\Table(name: 'share_links')]
class ShareLink
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'share_link_id', type: 'integer')]
    /** @phpstan-ignore property.unusedType */
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 64, unique: true)]
    #[Groups(['share_link:read'])]
    private ?string $token = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    #[Groups(['share_link:read'])]
    private \DateTimeImmutable $createdAt;

    // Relation unidirectionnelle volontaire (GiftList n'a pas besoin de connaître son ShareLink).
    // La suppression en cascade (RG-LIST-04) repose donc uniquement sur le ON DELETE CASCADE SQL
    // ci-dessous, pas sur un `cascade: ['remove']` Doctrine : si un ShareLink est un jour chargé
    // dans la même session que la suppression de sa GiftList, l'identity map Doctrine ne sera pas
    // informée que la ligne a disparu. Aucun code actuel ne charge les deux dans le même flux.
    #[ORM\OneToOne(targetEntity: GiftList::class)]
    #[ORM\JoinColumn(name: 'list_id', referencedColumnName: 'list_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private ?GiftList $list = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setToken(string $token): static
    {
        $this->token = $token;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getList(): ?GiftList
    {
        return $this->list;
    }

    public function setList(GiftList $list): static
    {
        $this->list = $list;

        return $this;
    }
}
