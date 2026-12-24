<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Media\Inspection;

use App\Application\Media\Exceptions\UnsupportedImageException;
use App\Infrastructure\Media\Inspection\HeaderImageInspector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class HeaderImageInspectorTest extends TestCase
{
    public static function unreadableContents(): iterable
    {
        yield 'empty' => [''];
        yield 'not an image' => ['plain text'];
        yield 'truncated jpeg' => ["\xFF\xD8\xFF\xE0"];
    }

    #[Test]
    public function it_reads_the_dimensions_from_the_header_alone(): void
    {
        $header = pack('N', 13).'IHDR'.pack('NN', 7000, 5000)."\x08\x02\x00\x00\x00";

        $dimensions = new HeaderImageInspector()->dimensions("\x89PNG\r\n\x1a\n".$header);

        self::assertSame(7000, $dimensions->width);
        self::assertSame(5000, $dimensions->height);
    }

    #[Test]
    #[DataProvider('unreadableContents')]
    public function it_rejects_unreadable_contents(string $contents): void
    {
        $this->expectException(UnsupportedImageException::class);

        new HeaderImageInspector()->dimensions($contents);
    }
}
