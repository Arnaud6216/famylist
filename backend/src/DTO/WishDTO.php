<?php

declare(strict_types=1);

namespace App\DTO;

use App\Service\TextSanitizer;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;

class WishDTO
{
    #[Assert\NotBlank(message: 'Le titre du souhait est obligatoire.', groups: ['create', 'replace'])]
    #[Assert\NotBlank(message: 'Le titre du souhait ne peut pas être vide.', allowNull: true, groups: ['partial'])]
    #[Assert\Length(
        max: 255,
        maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.'
    )]
    public ?string $title = null;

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

    /** @var list<string> */
    #[Ignore]
    private array $providedFields = [];

    /**
     * @param list<string> $fields
     */
    public function markProvidedFields(array $fields): void
    {
        $this->providedFields = $fields;
    }

    public function hasProvidedField(string $field): bool
    {
        return in_array($field, $this->providedFields, true);
    }

    /**
     * @param list<string> $allowedFields
     */
    public function hasAnyProvidedField(array $allowedFields): bool
    {
        return count(array_intersect($allowedFields, $this->providedFields)) > 0;
    }

    /**
     * Nettoie et assainit les chaînes textuelles et URLs avant validation/persistance.
     */
    public function sanitizeWith(TextSanitizer $textSanitizer): void
    {
        if (null !== $this->title) {
            $this->title = $textSanitizer->sanitizePlainText($this->title);
        }

        $this->comment = $textSanitizer->sanitizeNullablePlainText($this->comment);
        $this->websiteUrl = $textSanitizer->sanitizeNullablePlainText($this->websiteUrl);
        $this->pictureUrl = $textSanitizer->sanitizeNullablePlainText($this->pictureUrl);

        if ('' === $this->price) {
            $this->price = null;
        }
    }
}
