<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Domain\Shared\Contracts\ClockContract;
use Illuminate\Testing\TestResponse;
use Tests\Support\FrozenClock;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    protected const string NOW = '2026-11-19T12:00:00Z';


    protected FrozenClock $clock;


    protected function setUp(): void
    {
        parent::setUp();

        $this->clock = FrozenClock::at(self::NOW);
        $this->app->instance(ClockContract::class, $this->clock);
        $this->travelTo($this->clock->now());
        $this->withServerVariables(['HTTP_ACCEPT_LANGUAGE' => '']);
    }

    protected function advanceTime(string $modifier): void
    {
        $this->clock->advance($modifier);
        $this->travelTo($this->clock->now());
    }

    protected function assertApiError(
        TestResponse $response,
        int          $status,
        string       $code,
    ): TestResponse {
        $response->assertStatus($status)
            ->assertJsonPath('error.code', $code)
            ->assertJsonStructure(['error' => ['code', 'message', 'details', 'request_id']]);

        self::assertIsArray($response->json('error.details'));
        self::assertSame($response->headers->get('X-Request-Id'), $response->json('error.request_id'));

        return $response;
    }

    protected function assertPaginated(
        TestResponse $response,
        int          $total,
        int          $limit,
        int          $offset,
    ): TestResponse {
        $response->assertOk()
            ->assertJsonPath('meta.total', $total)
            ->assertJsonPath('meta.limit', $limit)
            ->assertJsonPath('meta.offset', $offset);

        self::assertIsArray($response->json('data'));
        self::assertTrue(array_is_list($response->json('data')));

        return $response;
    }
}
