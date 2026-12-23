<?php

declare(strict_types=1);

namespace Tests\Feature\Http\System;

use Illuminate\Auth\GenericUser;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\ApiTestCase;
use Tests\Support\CreatesUserPreferencesSchema;
use Tests\Support\UsesIsolatedPostgresSchema;

final class RateLimitTest extends ApiTestCase
{
    use CreatesUserPreferencesSchema;
    use UsesIsolatedPostgresSchema;


    #[Test]
    public function the_request_over_the_minute_limit_is_rejected(): void
    {
        for ($attempt = 1; $attempt <= 120; $attempt++) {
            $this->getJson(route('system.ping'))->assertOk();
        }

        $response = $this->getJson(route('system.ping'));

        $this->assertApiError($response, 429, 'TOO_MANY_REQUESTS')
            ->assertHeader('Retry-After', '60')
            ->assertJsonPath('error.details.retry_after_seconds', 60);
    }

    #[Test]
    public function the_limit_is_restored_after_a_minute(): void
    {
        config(['api.rate_limits.api' => 2]);
        $this->getJson(route('system.ping'))->assertOk();
        $this->getJson(route('system.ping'))->assertOk();
        $this->getJson(route('system.ping'))->assertTooManyRequests();

        $this->advanceTime('+61 seconds');

        $this->getJson(route('system.ping'))->assertOk();
    }

    #[Test]
    public function authenticated_users_have_their_own_buckets(): void
    {
        $this->createUserPreferencesSchema();
        config(['api.rate_limits.api' => 1]);

        $this->actingAs(new GenericUser(['id' => 1]))->getJson(route('system.ping'))->assertOk();
        $this->actingAs(new GenericUser(['id' => 1]))->getJson(route('system.ping'))->assertTooManyRequests();
        $this->actingAs(new GenericUser(['id' => 2]))->getJson(route('system.ping'))->assertOk();
    }
}
