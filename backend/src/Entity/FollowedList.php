<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FollowedListRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FollowedListRepository::class)]
#[ORM\Table(name: 'followed_lists')]
class FollowedList
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: GiftList::class)]
    #[ORM\JoinColumn(name: 'list_id', referencedColumnName: 'list_id', nullable: false, onDelete: 'CASCADE')]
    private ?GiftList $list = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, GiftList $list)
    {
        $this->user = $user;
        $this->list = $list;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getList(): ?GiftList
    {
        return $this->list;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
