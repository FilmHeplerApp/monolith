<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Auth;

use PHPUnit\Framework\Attributes\Test;

final class AuthenticatedRateLimitTest extends AuthApiTestCase
{
    #[Test]
    public function a_signed_in_user_shares_one_limit_across_ip_addresses(): void
    {
        config()->set('api.rate_limits.api', 1);
        $this->actingAsUser();

        $this->fromIp('10.0.0.1')->getJson(route('auth.sessions.index'))->assertOk();

        $this->assertApiError($this->fromIp('10.0.0.2')->getJson(route('auth.sessions.index')), 429, 'TOO_MANY_REQUESTS');
    }

    #[Test]
    public function users_behind_one_ip_address_have_separate_limits(): void
    {
        config()->set('api.rate_limits.api', 1);
        $first = $this->issueTokens($this->createUser());
        $second = $this->issueTokens($this->createUser(nickname: 'second', email: 'second@example.com'));

        $this->fromIp('10.0.0.1')->withToken($first->accessToken)->getJson(route('auth.sessions.index'))->assertOk();
        $this->fromIp('10.0.0.1')->withToken($second->accessToken)->getJson(route('auth.sessions.index'))->assertOk();
    }


    private function fromIp(string $ip): self
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    }
}
