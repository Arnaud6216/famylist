<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\WishRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: WishRepository::class)]
#[ORM\Table(name: 'wishes')]
class Wish
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'wish_id', type: 'integer')]
    // `shared_wish:read` expose volontairement cet identifiant séquentiel sur l'endpoint
    // public : le futur bouton de réservation (#13) en aura besoin pour cibler le souhait.
    // Un visiteur peut en déduire approximativement le volume global de souhaits créés sur
    // la plateforme ; jugé négligeable au regard des données réellement sensibles (jamais
    // exposées : reservedAt, reservedBy).
    #[Groups(['wish:read', 'shared_wish:read'])]
    /** @phpstan-ignore property.unusedType */
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Groups(['wish:read', 'shared_wish:read'])]
    #[Assert\NotBlank(message: 'Le titre du souhait est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['wish:read', 'shared_wish:read'])]
    private ?string $comment = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Groups(['wish:read', 'shared_wish:read'])]
    #[Assert\PositiveOrZero(message: 'Le prix doit être positif ou nul.')]
    private ?string $price = null;

    #[ORM\Column(name: 'website_url', type: Types::TEXT, nullable: true)]
    #[Groups(['wish:read', 'shared_wish:read'])]
    #[Assert\Url(
        protocols: ['http', 'https'],
        requireTld: true,
        message: 'Le lien marchand doit être une URL valide (http:// ou https://).'
    )]
    private ?string $websiteUrl = null;

    #[ORM\Column(name: 'picture_url', type: Types::TEXT, nullable: true)]
    #[Groups(['wish:read', 'shared_wish:read'])]
    #[Assert\Url(
        protocols: ['http', 'https'],
        requireTld: true,
        message: "L'URL de l'image doit être une URL valide (http:// ou https://)."
    )]
    private ?string $pictureUrl = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    #[Groups(['wish:read', 'shared_wish:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'reserved_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $reservedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'user_id', nullable: true, onDelete: 'SET NULL')]
    private ?User $reservedBy = null;

    #[ORM\ManyToOne(targetEntity: GiftList::class, inversedBy: 'wishes')]
    #[ORM\JoinColumn(name: 'list_id', referencedColumnName: 'list_id', nullable: false, onDelete: 'CASCADE')]
    private ?GiftList $giftList = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(?string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getWebsiteUrl(): ?string
    {
        return $this->websiteUrl;
    }

    public function setWebsiteUrl(?string $websiteUrl): static
    {
        $this->websiteUrl = $websiteUrl;

        return $this;
    }

    public function getPictureUrl(): ?string
    {
        return $this->pictureUrl;
    }

    public function setPictureUrl(?string $pictureUrl): static
    {
        $this->pictureUrl = $pictureUrl;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getReservedAt(): ?\DateTimeImmutable
    {
        return $this->reservedAt;
    }

    public function setReservedAt(?\DateTimeImmutable $reservedAt): static
    {
        $this->reservedAt = $reservedAt;

        return $this;
    }

    public function getReservedBy(): ?User
    {
        return $this->reservedBy;
    }

    public function setReservedBy(?User $reservedBy): static
    {
        $this->reservedBy = $reservedBy;

        return $this;
    }

    public function getGiftList(): ?GiftList
    {
        return $this->giftList;
    }

    public function setGiftList(?GiftList $giftList): static
    {
        $this->giftList = $giftList;

        return $this;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->giftList?->getUser()?->getId() === $user->getId();
    }
}
