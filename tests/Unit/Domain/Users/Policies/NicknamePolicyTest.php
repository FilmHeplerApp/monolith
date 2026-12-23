<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Users\Policies;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Policies\NicknamePolicy;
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
        yield 'exactly the minimum length' => ['anton'];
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
        yield 'one character short of the minimum' => ['anto'];
        yield 'four cyrillic letters taking eight bytes' => ['Анто'];
        yield 'only digits' => ['12345'];
        yield 'space inside' => ['an ton'];
        yield 'at sign' => ['an@ton'];
        yield 'punctuation' => ['anton!'];
        yield 'emoji' => ['anton🙂'];
    }
}
