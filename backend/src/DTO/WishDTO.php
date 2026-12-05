<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class WishDTO
{
    #[Assert\NotBlank(message: 'Le titre du souhait est obligatoire.', groups: ['create', 'replace'])]
    #[Assert\NotBlank(message: 'Le titre du souhait ne peut pas être vide.', allowNull: true, groups: ['partial'])]
    #[Assert\Length(
        min: 2,
        max: 255,
        minMessage: 'Le titre doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.'
    )]
    public ?string $title = null;

    #[Assert\Length(
        max: 2000,
        maxMessage: 'Le commentaire ne peut pas dépasser {{ limit }} caractères.'
    )]
    public ?string $comment = null;

    #[Assert\Type(type: 'numeric', message: 'Le prix doit être un nombre valide.')]
    #[Assert\PositiveOrZero(message: 'Le prix doit être positif ou nul.')]
    #[Assert\LessThanOrEqual(
        value: 99999999.99,
        message: 'Le prix ne peut pas dépasser 99 999 999,99 €.'
    )]
    public mixed $price = null;

    #[Assert\Url(
        protocols: ['http', 'https'],
        requireTld: true,
        message: 'Le lien marchand doit être une URL valide (http:// ou https://).'
    )]
    #[Assert\Length(
        max: 2048,
        maxMessage: 'Le lien marchand ne peut pas dépasser {{ limit }} caractères.'
    )]
    public ?string $websiteUrl = null;

    #[Assert\Url(
        protocols: ['http', 'https'],
        requireTld: true,
        message: "L'URL de l'image doit être une URL valide (http:// ou https://)."
    )]
    #[Assert\Length(
        max: 2048,
        maxMessage: "L'URL de l'image ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $pictureUrl = null;
}
