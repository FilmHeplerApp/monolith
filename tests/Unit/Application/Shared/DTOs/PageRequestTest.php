<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Shared\DTOs;

use App\Application\Shared\DTOs\Page;
use App\Application\Shared\DTOs\PageRequest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PageRequestTest extends TestCase
{
    public static function validBounds(): array
    {
        return [
            'minimal limit' => [1, 0],
            'maximal limit' => [100, 0],
            'large offset' => [20, 1_000_000],
        ];
    }

    public static function invalidBounds(): array
    {
        return [
            'zero limit' => [0, 0],
            'limit above maximum' => [101, 0],
            'negative limit' => [-1, 0],
            'negative offset' => [20, -1],
        ];
    }


    #[Test]
    #[DataProvider('validBounds')]
    public function it_accepts_bounds(int $limit, int $offset): void
    {
        $request = new PageRequest($limit, $offset);

        self::assertSame($limit, $request->limit);
        self::assertSame($offset, $request->offset);
    }

    #[Test]
    #[DataProvider('invalidBounds')]
    public function it_rejects_values_out_of_range(int $limit, int $offset): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PageRequest($limit, $offset);
    }

    #[Test]
    public function a_page_requires_a_list_of_items_and_a_non_negative_total(): void
    {
        $page = new Page(['a', 'b'], 2, new PageRequest(20, 0));

        self::assertSame(['a', 'b'], $page->items);

        $this->expectException(InvalidArgumentException::class);

        new Page(['first' => 'a'], 1, new PageRequest(20, 0));
    }

    #[Test]
    public function a_page_rejects_a_negative_total(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Page([], -1, new PageRequest(20, 0));
    }
}
