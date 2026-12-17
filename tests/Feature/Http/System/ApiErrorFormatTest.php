<?php

declare(strict_types=1);

namespace Tests\Feature\Http\System;

use App\Interfaces\Http\Errors\ApiError;
use App\Interfaces\Http\Errors\ApiErrorException;
use App\Interfaces\Http\Errors\Codes\CommonErrorCode;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Feature\Http\ApiTestCase;

final class ApiErrorFormatTest extends ApiTestCase
{
    #[Test]
    public function an_unknown_route_returns_the_error_envelope(): void
    {
        $response = $this->getJson('/api/v1/nope');

        $this->assertApiError($response, 404, 'NOT_FOUND');
        self::assertSame('{}', json_encode($response->getData()->error->details));
        $this->assertApiError($this->get('/api/v1/nope'), 404, 'NOT_FOUND');
    }

    #[Test]
    public function a_wrong_method_returns_the_error_envelope(): void
    {
        $this->assertApiError($this->postJson(route('system.ping')), 405, 'METHOD_NOT_ALLOWED');
    }

    #[Test]
    public function an_unexpected_failure_hides_the_details_and_is_reported(): void
    {
        config(['app.debug' => true]);
        Route::middleware('api')->get('/api/v1/testing/boom', static fn () => throw new RuntimeException('Secret details.'));
        $reported = [];
        Log::listen(static function ($message) use (&$reported): void {
            $reported[] = $message;
        });

        $response = $this->withHeader('X-Request-Id', 'failure-request-1')->getJson('/api/v1/testing/boom');

        $this->assertApiError($response, 500, 'INTERNAL_ERROR');
        self::assertStringNotContainsString('Secret details', (string) $response->getContent());
        self::assertStringNotContainsString('trace', (string) $response->getContent());
        self::assertSame(__('api_errors.internal_error'), $response->json('error.message'));
        self::assertCount(1, $reported);
        self::assertSame('error', $reported[0]->level);
        self::assertSame('Secret details.', $reported[0]->message);
        self::assertSame('failure-request-1', $reported[0]->context['request_id']);
        self::assertArrayHasKey('user_id', $reported[0]->context);
    }

    #[Test]
    public function client_errors_are_not_reported(): void
    {
        Route::middleware('api')->get('/api/v1/testing/conflict', static fn () => throw new ApiErrorException(
            new ApiError(409, CommonErrorCode::Conflict, ['version' => 3]),
        ));
        $reported = 0;
        Log::listen(static function () use (&$reported): void {
            $reported++;
        });

        $this->assertApiError($this->getJson('/api/v1/nope'), 404, 'NOT_FOUND');
        $this->assertApiError($this->getJson('/api/v1/testing/conflict'), 409, 'CONFLICT')
            ->assertJsonPath('error.details.version', 3);

        self::assertSame(0, $reported);
    }

    #[Test]
    public function an_exception_outside_the_api_is_reported_even_when_the_api_would_map_it_to_a_client_error(): void
    {
        $reported = 0;
        Log::listen(static function () use (&$reported): void {
            $reported++;
        });

        report(new ApiErrorException(new ApiError(409, CommonErrorCode::Conflict)));

        self::assertSame(1, $reported);
    }

    #[Test]
    public function a_failing_user_lookup_does_not_break_the_error_response(): void
    {
        Auth::viaRequest('failing', static fn () => throw new RuntimeException('Users storage is unavailable.'));
        config(['auth.guards.failing' => ['driver' => 'failing']]);
        Auth::shouldUse('failing');
        Route::middleware('api')->get('/api/v1/testing/boom', static fn () => throw new RuntimeException('Database is down.'));
        Log::spy();

        $response = $this->getJson('/api/v1/testing/boom');

        $this->assertApiError($response, 500, 'INTERNAL_ERROR');
        Log::shouldHaveReceived('error')
            ->withArgs(static fn (string $message, array $context): bool => $message === 'Database is down.'
                && $context['user_id'] === null)
            ->once();
    }

    #[Test]
    public function a_missing_authentication_returns_unauthenticated(): void
    {
        Route::middleware('api')->get('/api/v1/testing/auth', static fn () => throw new AuthenticationException);

        $this->assertApiError($this->getJson('/api/v1/testing/auth'), 401, 'UNAUTHENTICATED');
    }

    #[Test]
    public function too_large_payload_and_unavailable_service_use_their_codes(): void
    {
        Route::middleware('api')->get('/api/v1/testing/large', static fn () => abort(413));
        Route::middleware('api')->get('/api/v1/testing/down', static fn () => abort(503));

        $this->assertApiError($this->getJson('/api/v1/testing/large'), 413, 'PAYLOAD_TOO_LARGE');
        $this->assertApiError($this->getJson('/api/v1/testing/down'), 503, 'SERVICE_UNAVAILABLE');
    }

    #[Test]
    public function an_unreadable_json_body_is_a_bad_request(): void
    {
        Route::middleware('api')->post('/api/v1/testing/echo', static fn (Request $request) => ['data' => $request->all()]);

        $response = $this->call('POST', '/api/v1/testing/echo', server: ['CONTENT_TYPE' => 'application/json'], content: '{"broken":');

        $this->assertApiError($response, 400, 'BAD_REQUEST');
    }

    #[Test]
    public function an_unsupported_content_type_is_a_bad_request(): void
    {
        Route::middleware('api')->post('/api/v1/testing/echo', static fn (Request $request) => ['data' => $request->all()]);

        $plain = $this->call('POST', '/api/v1/testing/echo', server: ['CONTENT_TYPE' => 'text/plain'], content: 'hello');
        $form = $this->call(
            'POST',
            '/api/v1/testing/echo',
            server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'],
            content: 'name=value',
        );

        $this->assertApiError($plain, 400, 'BAD_REQUEST');
        $this->assertApiError($form, 400, 'BAD_REQUEST');
    }

    #[Test]
    public function json_multipart_and_empty_bodies_are_accepted(): void
    {
        Route::middleware('api')->post('/api/v1/testing/echo', static fn (Request $request) => ['data' => $request->all()]);

        $this->postJson('/api/v1/testing/echo', ['name' => 'value'])->assertOk()->assertJsonPath('data.name', 'value');
        $this->call('POST', '/api/v1/testing/echo', ['name' => 'value'], server: ['CONTENT_TYPE' => 'multipart/form-data; boundary=x'])->assertOk();
        $this->call('POST', '/api/v1/testing/echo')->assertOk();
    }

    #[Test]
    public function a_web_request_is_not_wrapped_into_the_api_envelope(): void
    {
        $response = $this->get('/web-route-that-does-not-exist');

        $response->assertNotFound();
        self::assertNull($response->headers->get('X-Request-Id'));
    }
}
