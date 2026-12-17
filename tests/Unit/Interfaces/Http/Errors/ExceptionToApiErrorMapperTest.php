<?php

declare(strict_types=1);

namespace Tests\Unit\Interfaces\Http\Errors;

use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiErrorException;
use App\Interfaces\Http\Errors\ApiExceptionMapping;
use App\Interfaces\Http\Errors\Codes\CommonErrorCode;
use App\Interfaces\Http\Errors\ExceptionToApiErrorMapper;
use App\Interfaces\Http\Errors\Mappings\HttpExceptionMapping;
use DomainException;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\Support\Http\TestErrorCode;
use Throwable;

final class ExceptionToApiErrorMapperTest extends TestCase
{
    #[Test]
    public function the_first_supporting_mapping_wins(): void
    {
        $mapper = new ExceptionToApiErrorMapper([
            $this->mapping(RuntimeException::class, TestErrorCode::First),
            $this->mapping(DomainException::class, TestErrorCode::Second),
            $this->mapping(LogicException::class, TestErrorCode::Third),
        ]);

        self::assertSame(TestErrorCode::Second, $mapper->map(new DomainException)->code);
        self::assertSame(TestErrorCode::Third, $mapper->map(new LogicException)->code);
    }

    #[Test]
    public function mappings_are_read_lazily_from_an_iterable(): void
    {
        $mapper = new ExceptionToApiErrorMapper((function (): iterable {
            yield $this->mapping(DomainException::class, TestErrorCode::FromGenerator);
        })());

        self::assertSame(TestErrorCode::FromGenerator, $mapper->map(new DomainException)->code);
    }

    #[Test]
    public function an_unknown_exception_becomes_an_internal_error(): void
    {
        $error = (new ExceptionToApiErrorMapper([$this->mapping(DomainException::class, TestErrorCode::Domain)]))
            ->map(new RuntimeException('Secret'));

        self::assertSame(500, $error->status);
        self::assertSame(CommonErrorCode::InternalError, $error->code);
        self::assertSame([], $error->details);
    }

    #[Test]
    public function an_api_error_exception_is_returned_without_mappings(): void
    {
        $expected = new ApiError(409, CommonErrorCode::Conflict);

        self::assertSame($expected, (new ExceptionToApiErrorMapper([]))->map(new ApiErrorException($expected)));
    }

    #[Test]
    public function http_exceptions_keep_status_code_and_retry_after(): void
    {
        $mapper = new ExceptionToApiErrorMapper([new HttpExceptionMapping]);

        $throttled = $mapper->map(new TooManyRequestsHttpException(42));
        $gone = $mapper->map(new HttpException(410));
        $badGateway = $mapper->map(new HttpException(502));

        self::assertSame([429, 'TOO_MANY_REQUESTS', ['retry_after_seconds' => 42]], [$throttled->status, $throttled->code->code(), $throttled->details]);
        self::assertSame('42', (string) $throttled->headers['Retry-After']);
        self::assertSame([410, 'BAD_REQUEST'], [$gone->status, $gone->code->code()]);
        self::assertSame([500, 'INTERNAL_ERROR'], [$badGateway->status, $badGateway->code->code()]);
    }


    private function mapping(string $exceptionClass, TestErrorCode $code): ApiExceptionMapping
    {
        return new readonly class($exceptionClass, $code) implements ApiExceptionMapping
        {
            public function __construct(
                private string        $exceptionClass,
                private TestErrorCode $code,
            ) {}

            public function supports(Throwable $exception): bool
            {
                return $exception instanceof $this->exceptionClass;
            }

            public function map(Throwable $exception): ApiError
            {
                return new ApiError(400, $this->code);
            }
        };
    }
}
