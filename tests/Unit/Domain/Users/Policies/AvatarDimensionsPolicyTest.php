<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Users\Policies;

use App\Domain\Users\Exceptions\InvalidAvatarDimensionsException;
use App\Domain\Users\Policies\AvatarDimensionsPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AvatarDimensionsPolicyTest extends TestCase
{
    public static function allowedDimensions(): iterable
    {
        yield 'the smallest square' => [128, 128];
        yield 'the longest side' => [8000, 128];
        yield 'the most pixels' => [5000, 5000];
    }

    public static function forbiddenDimensions(): iterable
    {
        yield 'narrow' => [127, 1000];
        yield 'low' => [1000, 127];
        yield 'too wide' => [8001, 128];
        yield 'too high' => [128, 8001];
        yield 'too many pixels' => [5001, 5000];
    }

    #[Test]
    #[DataProvider('allowedDimensions')]
    public function it_allows_dimensions_within_the_limits(int $width, int $height): void
    {
        $this->policy()->assertAllowed($width, $height);

        $this->addToAssertionCount(1);
    }

    #[Test]
    #[DataProvider('forbiddenDimensions')]
    public function it_rejects_dimensions_outside_the_limits(int $width, int $height): void
    {
        try {
            $this->policy()->assertAllowed($width, $height);
            self::fail('Dimensions outside the limits must be rejected.');
        } catch (InvalidAvatarDimensionsException $exception) {
            self::assertSame(
                [$width, $height, 128, 8000, 25_000_000],
                [$exception->width, $exception->height, $exception->minSide, $exception->maxSide, $exception->maxPixels],
            );
        }
    }


    private function policy(): AvatarDimensionsPolicy
    {
        return new AvatarDimensionsPolicy(minSide: 128, maxSide: 8000, maxPixels: 25_000_000);
    }
}
