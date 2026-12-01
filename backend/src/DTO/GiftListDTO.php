<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class GiftListDTO
{
    #[Assert\NotBlank(message: 'Le titre de la liste est obligatoire.', groups: ['create', 'replace'])]
    #[Assert\NotBlank(message: 'Le titre de la liste ne peut pas être vide.', allowNull: true, groups: ['partial'])]
    #[Assert\Length(
        min: 2,
        max: 255,
        minMessage: 'Le titre doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.'
    )]
    public ?string $title = null;

    #[Assert\Length(
        max: 2000,
        maxMessage: 'La description ne peut pas dépasser {{ limit }} caractères.'
    )]
    public ?string $description = null;
}
