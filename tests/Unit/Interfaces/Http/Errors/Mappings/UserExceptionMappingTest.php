<?php

declare(strict_types=1);

namespace Tests\Unit\Interfaces\Http\Errors\Mappings;

use App\Domain\Users\Exceptions\InvalidUserValueException;
use App\Domain\Users\Exceptions\UserAlreadyExistsException;
use App\Domain\Users\Exceptions\UserConcurrentModificationException;
use App\Interfaces\Http\Errors\Codes\AuthErrorCode;
use App\Interfaces\Http\Errors\Codes\CommonErrorCode;
use App\Interfaces\Http\Errors\ExceptionToApiErrorMapper;
use App\Interfaces\Http\Errors\Mappings\UserExceptionMapping;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class UserExceptionMappingTest extends TestCase
{
    #[Test]
    public function an_invalid_user_value_is_a_validation_error_on_its_field(): void
    {
        $error = new UserExceptionMapping()->map(InvalidUserValueException::nicknameTooShort(5));

        self::assertSame(422, $error->status);
        self::assertSame(CommonErrorCode::ValidationFailed, $error->code);
        self::assertSame(['fields' => ['nickname' => ['Nickname must contain at least 5 characters.']]], $error->details);
    }

    #[Test]
    public function an_invalid_user_value_without_a_field_has_no_field_errors(): void
    {
        $error = new UserExceptionMapping()->map(InvalidUserValueException::nonExistentUser());

        self::assertSame(422, $error->status);
        self::assertSame(['fields' => []], $error->details);
    }

    #[Test]
    public function a_concurrent_modification_is_a_conflict(): void
    {
        $error = new UserExceptionMapping()->map(UserConcurrentModificationException::byId(42));

        self::assertSame(409, $error->status);
        self::assertSame(CommonErrorCode::Conflict, $error->code);
        self::assertSame([], $error->details);
    }

    #[Test]
    public function it_supports_only_user_exceptions(): void
    {
        $mapping = new UserExceptionMapping;

        self::assertTrue($mapping->supports(InvalidUserValueException::nonExistentUser()));
        self::assertTrue($mapping->supports(UserConcurrentModificationException::byId(42)));
        self::assertFalse($mapping->supports(UserAlreadyExistsException::emailTaken()));
        self::assertFalse($mapping->supports(new RuntimeException));
    }

    #[Test]
    public function the_application_maps_user_exceptions_through_the_registered_mappings(): void
    {
        $mapper = $this->app->make(ExceptionToApiErrorMapper::class);

        self::assertSame(CommonErrorCode::ValidationFailed, $mapper->map(InvalidUserValueException::nonExistentUser())->code);
        self::assertSame(CommonErrorCode::Conflict, $mapper->map(UserConcurrentModificationException::byId(42))->code);
        self::assertSame(AuthErrorCode::EmailTaken, $mapper->map(UserAlreadyExistsException::emailTaken())->code);
    }
}
