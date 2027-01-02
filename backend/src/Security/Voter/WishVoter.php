<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\User;
use App\Entity\Wish;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Wish>
 */
class WishVoter extends Voter
{
    public const EDIT = 'WISH_EDIT';
    public const DELETE = 'WISH_DELETE';
    public const RESERVE = 'WISH_RESERVE';
    public const CANCEL_RESERVATION = 'WISH_CANCEL_RESERVATION';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE, self::RESERVE, self::CANCEL_RESERVATION], true)
            && $subject instanceof Wish;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Wish $wish */
        $wish = $subject;

        // RG-RESERV-04 : un propriétaire ne peut jamais réserver un souhait de sa propre liste
        // (interdiction d'auto-réservation), contrairement à EDIT/DELETE qui lui sont réservés.
        if (self::RESERVE === $attribute) {
            return !$wish->isOwnedBy($user);
        }

        // RG-CANCEL-01 : seul le réservant en personne peut annuler sa réservation, même le
        // propriétaire de la liste en est exclu (contrairement à EDIT/DELETE qui lui sont réservés).
        if (self::CANCEL_RESERVATION === $attribute) {
            return null !== $wish->getReservedBy() && $wish->getReservedBy()->getId() === $user->getId();
        }

        return $wish->isOwnedBy($user);
    }
}
