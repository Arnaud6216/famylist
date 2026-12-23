<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\ShareTokenGenerator;
use PHPUnit\Framework\TestCase;

class ShareTokenGeneratorTest extends TestCase
{
    public function testGenerateMatchesExpectedFormat(): void
    {
        $token = (new ShareTokenGenerator())->generate();

        $this->assertMatchesRegularExpression('/^share-[0-9a-f]{32}$/', $token);
        $this->assertSame(38, strlen($token));
    }

    public function testGenerateProducesUniqueTokensAcrossCalls(): void
    {
        $generator = new ShareTokenGenerator();

        $tokens = [];
        for ($i = 0; $i < 100; ++$i) {
            $tokens[] = $generator->generate();
        }

        $this->assertCount(100, array_unique($tokens));
    }
}
