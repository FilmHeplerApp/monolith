<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Users\Services;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Services\NicknamePolicy;
use App\Domain\Users\ValueObjects\User\Nickname;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class NicknamePolicyTest extends TestCase
{
    #[Test]
    #[DataProvider('allowedNicknames')]
    public function it_allows_a_nickname(string $nickname): void
    {
        new NicknamePolicy()->assertAllowed(Nickname::createFromString($nickname));

        $this->addToAssertionCount(1);
    }

    public static function allowedNicknames(): iterable
    {
        yield 'latin' => ['anton'];
        yield 'cyrillic' => ['Антон'];
        yield 'with separators' => ['a.n_t-1'];
        yield 'digits and letters' => ['007bond'];
    }

    #[Test]
    #[DataProvider('rejectedNicknames')]
    public function it_rejects_a_nickname(string $nickname): void
    {
        $this->expectException(InvalidUserValueException::class);

        new NicknamePolicy()->assertAllowed(Nickname::createFromString($nickname));
    }

    public static function rejectedNicknames(): iterable
    {
        yield 'two characters' => ['ab'];
        yield 'only digits' => ['12345'];
        yield 'space inside' => ['an ton'];
        yield 'at sign' => ['an@ton'];
        yield 'emoji' => ['anton🙂'];
    }
}
