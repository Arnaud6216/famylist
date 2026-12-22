<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Génère des jetons d'accès public imprévisibles pour les liens de partage (RG-SHARE-01).
 *
 * Format `share-{hash32}` : préfixe `share-` suivi de 32 caractères hexadécimaux
 * (16 octets issus de random_bytes, soit 128 bits d'entropie cryptographique).
 */
class ShareTokenGenerator
{
    public function generate(): string
    {
        return 'share-'.bin2hex(random_bytes(16));
    }
}
