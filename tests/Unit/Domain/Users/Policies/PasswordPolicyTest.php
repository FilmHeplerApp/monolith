<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Users\Policies;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Policies\PasswordPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PasswordPolicyTest extends TestCase
{
    #[Test]
    #[DataProvider('allowedPasswords')]
    public function it_allows_a_password(string $password): void
    {
        new PasswordPolicy()->assertAllowed($password);

        $this->addToAssertionCount(1);
    }

    public static function allowedPasswords(): iterable
    {
        yield 'minimum length' => ['abcdefg'];
        yield 'cyrillic with spaces inside' => ['пароль с пробелом'];
        yield 'emoji' => ['secret🙂pass'];
        yield 'exactly 72 bytes' => [str_repeat('a', 72)];
    }

    #[Test]
    #[DataProvider('rejectedPasswords')]
    public function it_rejects_a_password(string $password, string $message): void
    {
        try {
            new PasswordPolicy()->assertAllowed($password);
            self::fail('The password must be rejected.');
        } catch (InvalidUserValueException $exception) {
            self::assertSame(InvalidUserValueException::FIELD_PASSWORD, $exception->field);
            self::assertStringContainsString($message, $exception->getMessage());
        }
    }

    public static function rejectedPasswords(): iterable
    {
        yield 'six characters' => ['abcdef', '7'];
        yield 'six cyrillic letters taking twelve bytes' => ['пароль', '7'];
        yield 'seventy three bytes' => [str_repeat('a', 73), '72'];
        yield 'thirty seven cyrillic letters' => [str_repeat('я', 37), '72'];
        yield 'dollar' => ['secret$pass', '$'];
        yield 'pound' => ['secret£pass', '£'];
        yield 'at' => ['secret@pass', '@'];
        yield 'hash' => ['secret#pass', '#'];
        yield 'leading space' => [' secretpass', 'character'];
        yield 'trailing no-break space' => ["secretpass\u{00A0}", 'character'];
        yield 'control character' => ["secret\u{0007}pass", 'character'];
        yield 'null byte' => ["secret\x00pass", 'character'];
        yield 'invalid utf-8' => ["secret\xFFpass", 'character'];
    }
}
