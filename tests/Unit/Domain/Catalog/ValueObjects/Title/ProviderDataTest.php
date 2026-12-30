<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Catalog\ValueObjects\Title;

use App\Domain\Catalog\Exceptions\InvalidCatalogValueException;
use App\Domain\Catalog\ValueObjects\Title\ProviderData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProviderDataTest extends TestCase
{
    #[Test]
    #[DataProvider('validValues')]
    public function it_accepts_known_and_unknown_values(?float $score, ?int $numberOfRatings): void
    {
        $providerData = ProviderData::create('shikimori', $score, $numberOfRatings, null);

        self::assertSame($score, $providerData->getScore());
        self::assertSame($numberOfRatings, $providerData->getNumberOfRatings());
    }

    public static function validValues(): array
    {
        return [
            'minimum' => [0.0, 0],
            'maximum' => [10.0, 65230],
            'unknown' => [null, null],
        ];
    }

    #[Test]
    #[DataProvider('invalidValues')]
    public function it_rejects_invalid_values(string $source, float $score, int $numberOfRatings): void
    {
        $this->expectException(InvalidCatalogValueException::class);

        ProviderData::create($source, $score, $numberOfRatings, null);
    }

    public static function invalidValues(): array
    {
        return [
            'blank source' => [' ', 5.0, 1],
            'score below the range' => ['shikimori', -0.01, 1],
            'score above the range' => ['shikimori', 10.01, 1],
            'score is not a number' => ['shikimori', NAN, 1],
            'infinite score' => ['shikimori', INF, 1],
            'negative number of ratings' => ['shikimori', 5.0, -1],
        ];
    }
}
