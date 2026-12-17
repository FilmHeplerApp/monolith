<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Users\Services;

use App\Domain\Users\Services\SecretPhraseNormalizer;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SecretPhraseNormalizerTest extends TestCase
{
    #[Test]
    public function it_lowercases_replaces_yo_and_collapses_separators(): void
    {
        $normalized = new SecretPhraseNormalizer()->normalize("  Ёлка  ДОМ,кот ,\tлес\nмир сад сыр чай нос рот лук мох ");

        self::assertSame('елка дом кот лес мир сад сыр чай нос рот лук мох', $normalized);
    }

    #[Test]
    public function it_requires_exactly_twelve_words(): void
    {
        $normalizer = new SecretPhraseNormalizer;

        self::assertNull($normalizer->normalize(implode(' ', array_fill(0, 11, 'дом'))));
        self::assertNull($normalizer->normalize(implode(' ', array_fill(0, 13, 'дом'))));
        self::assertNull($normalizer->normalize(''));
    }

    #[Test]
    public function the_digest_is_short_enough_for_bcrypt(): void
    {
        $normalizer = new SecretPhraseNormalizer;
        $phrase = (string) $normalizer->normalize(implode(' ', array_fill(0, 12, 'черника')));

        self::assertGreaterThan(72, strlen($phrase));
        self::assertSame(64, strlen($normalizer->digest($phrase)));
        self::assertNotSame($normalizer->digest($phrase), $normalizer->digest(str_replace('черника черника', 'черника черникх', $phrase)));
    }
}
