<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

class TextSanitizer
{
    public function __construct(
        private readonly HtmlSanitizerInterface $htmlSanitizer,
    ) {
    }

    /**
     * Supprime les balises dangereuses et leur contenu (<script>, <style>, etc.)
     * puis retire les éventuelles balises de mise en forme tout en conservant le texte brut.
     */
    public function sanitizePlainText(string $value): string
    {
        $sanitized = strip_tags($this->htmlSanitizer->sanitize($value));
        $restored = str_replace(
            ['&amp;', '&#38;', '&#039;', '&apos;', '&quot;', '&#34;'],
            ['&', '&', "'", "'", '"', '"'],
            $sanitized
        );

        return trim($restored);
    }

    public function sanitizeNullablePlainText(?string $value): ?string
    {
        if (null === $value) {
            return null;
        }

        $sanitized = $this->sanitizePlainText($value);

        return '' === $sanitized ? null : $sanitized;
    }
}
