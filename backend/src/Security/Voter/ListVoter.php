<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\GiftList;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, GiftList>
 */
class ListVoter extends Voter
{
    public const VIEW = 'LIST_VIEW';
    public const EDIT = 'LIST_EDIT';
    public const DELETE = 'LIST_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE], true)
            && $subject instanceof GiftList;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var GiftList $giftList */
        $giftList = $subject;

        return $giftList->getUser()?->getId() === $user->getId();
    }
}
