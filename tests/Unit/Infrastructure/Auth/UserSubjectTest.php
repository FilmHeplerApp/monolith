<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Auth;

use App\Infrastructure\Auth\UserSubject;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UserSubjectTest extends TestCase
{
    #[Test]
    #[DataProvider('userIds')]
    public function it_converts_a_user_id(string $subject, int $userId): void
    {
        self::assertTrue(UserSubject::isValid($subject));
        self::assertSame($userId, UserSubject::toUserId($subject));
    }

    public static function userIds(): iterable
    {
        yield 'one' => ['1', 1];
        yield 'regular id' => ['42', 42];
        yield 'largest integer' => ['9223372036854775807', PHP_INT_MAX];
    }

    #[Test]
    #[DataProvider('notUserIds')]
    public function it_rejects_a_subject_that_is_not_a_user_id(string $subject): void
    {
        self::assertFalse(UserSubject::isValid($subject));
        $this->expectException(InvalidArgumentException::class);

        UserSubject::toUserId($subject);
    }

    public static function notUserIds(): iterable
    {
        yield 'empty' => [''];
        yield 'zero' => ['0'];
        yield 'leading zero' => ['042'];
        yield 'negative' => ['-1'];
        yield 'plus sign' => ['+1'];
        yield 'fraction' => ['1.5'];
        yield 'exponent' => ['1e3'];
        yield 'letters' => ['user-1'];
        yield 'leading space' => [' 1'];
        yield 'trailing newline' => ["1\n"];
        yield 'one above the largest integer' => ['9223372036854775808'];
        yield 'nineteen nines' => ['9999999999999999999'];
        yield 'twenty digits' => ['10000000000000000000'];
    }
}
