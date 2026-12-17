<?php

declare(strict_types=1);

namespace Tests\Feature\Http\System;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\ApiTestCase;

final class RequestIdTest extends ApiTestCase
{
    private const string ULID_PATTERN = '/\A[0-9A-HJKMNP-TV-Z]{26}\z/';


    public static function invalidRequestIds(): array
    {
        return [
            'markup' => ['<script>'],
            'spaces' => ['bad id with spaces'],
            'too short' => ['abc-123'],
            'too long' => [str_repeat('a', 65)],
        ];
    }


    #[Test]
    public function a_request_id_is_generated_when_the_client_sends_none(): void
    {
        $response = $this->getJson(route('system.ping'));

        self::assertMatchesRegularExpression(self::ULID_PATTERN, (string) $response->headers->get('X-Request-Id'));
    }

    #[Test]
    public function a_valid_client_request_id_is_returned_as_is(): void
    {
        $this->withHeader('X-Request-Id', 'client-request-0001')
            ->getJson(route('system.ping'))
            ->assertHeader('X-Request-Id', 'client-request-0001');

        $this->withHeader('X-Request-Id', 'client-request-0002')
            ->getJson('/api/v1/nope')
            ->assertHeader('X-Request-Id', 'client-request-0002')
            ->assertJsonPath('error.request_id', 'client-request-0002');
    }

    #[Test]
    #[DataProvider('invalidRequestIds')]
    public function an_invalid_client_request_id_is_replaced_with_a_ulid(string $requestId): void
    {
        $response = $this->withHeader('X-Request-Id', $requestId)->getJson(route('system.ping'));

        self::assertMatchesRegularExpression(self::ULID_PATTERN, (string) $response->headers->get('X-Request-Id'));
    }
}
