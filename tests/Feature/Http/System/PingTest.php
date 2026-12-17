<?php

declare(strict_types=1);

namespace Tests\Feature\Http\System;

use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\ApiTestCase;

final class PingTest extends ApiTestCase
{
    #[Test]
    public function ping_returns_the_status_and_the_clock_time(): void
    {
        $response = $this->getJson(route('system.ping'));

        $response->assertOk()
            ->assertExactJson(['data' => ['status' => 'ok', 'time' => '2026-11-19T12:00:00Z']])
            ->assertHeader('X-Request-Id');
        self::assertSame('/api/v1/ping', parse_url(route('system.ping'), PHP_URL_PATH));
    }

    #[Test]
    public function ping_uses_the_injected_clock(): void
    {
        $this->advanceTime('+90 minutes');

        $this->getJson(route('system.ping'))->assertJsonPath('data.time', '2026-11-19T13:30:00Z');
    }
}
