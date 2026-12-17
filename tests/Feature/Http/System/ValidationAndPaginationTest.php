<?php

declare(strict_types=1);

namespace Tests\Feature\Http\System;

use App\Application\Shared\DTOs\Page;
use App\Interfaces\Http\Resources\PaginatedCollection;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Http\ApiTestCase;
use Tests\Support\Http\NamedItemResource;
use Tests\Support\Http\PaginatedListRequest;
use Tests\Support\Http\UnvalidatedPaginationRequest;

final class ValidationAndPaginationTest extends ApiTestCase
{
    private const string URI = '/api/v1/testing/items';


    public static function outOfRangePagination(): array
    {
        return [
            'limit zero' => ['limit=0', 'limit'],
            'limit above maximum' => ['limit=101', 'limit'],
            'negative offset' => ['offset=-1', 'offset'],
        ];
    }

    public static function malformedListParameters(): array
    {
        return [
            'limit not a number' => ['limit=ten', 'limit'],
            'offset not a number' => ['offset=first', 'offset'],
            'unknown sort' => ['sort=random', 'sort'],
        ];
    }

    #[Test]
    public function an_invalid_form_request_returns_validation_failed_with_fields(): void
    {
        $response = $this->getJson(self::URI.'?email=not-an-email&limit=500');

        $this->assertApiError($response, 422, 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['details' => ['fields' => ['email', 'limit']]]]);
        self::assertIsString($response->json('error.details.fields.email.0'));
        self::assertSame(__('api_errors.validation_failed'), $response->json('error.message'));
    }

    #[Test]
    #[DataProvider('outOfRangePagination')]
    public function out_of_range_pagination_is_rejected_instead_of_clamped(string $query, string $field): void
    {
        $response = $this->getJson(self::URI.'?'.$query);

        $this->assertApiError($response, 422, 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['details' => ['fields' => [$field]]]]);
    }

    #[Test]
    #[DataProvider('malformedListParameters')]
    public function malformed_list_parameters_are_rejected(string $query, string $field): void
    {
        $response = $this->getJson(self::URI.'?'.$query);

        $this->assertApiError($response, 422, 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['details' => ['fields' => [$field]]]]);
    }

    #[Test]
    public function the_default_page_is_returned_with_meta(): void
    {
        $response = $this->getJson(self::URI);

        $this->assertPaginated($response, 45, 20, 0)
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('data.0', ['name' => 'item-1', 'note' => null]);
    }

    #[Test]
    public function the_requested_page_and_the_boundaries_are_respected(): void
    {
        $this->assertPaginated($this->getJson(self::URI.'?limit=10&offset=40'), 45, 10, 40)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.name', 'item-41');
        $this->assertPaginated($this->getJson(self::URI.'?limit=1'), 45, 1, 0)->assertJsonCount(1, 'data');
        $this->assertPaginated($this->getJson(self::URI.'?limit=100&offset=100'), 45, 100, 100)->assertJsonCount(0, 'data');
    }

    #[Test]
    public function a_request_without_pagination_rules_ignores_raw_parameters(): void
    {
        Route::middleware('api')->get('/api/v1/testing/unvalidated', static fn (UnvalidatedPaginationRequest $request): PaginatedCollection => new PaginatedCollection(
            new Page([], 0, $request->pagination()),
            NamedItemResource::class,
        ));

        $response = $this->getJson('/api/v1/testing/unvalidated?limit=abc&offset=-5');

        $this->assertPaginated($response, 0, 20, 0);
    }

    #[Test]
    public function a_page_without_total_omits_it_from_meta(): void
    {
        Route::middleware('api')->get('/api/v1/testing/no-total', static fn (PaginatedListRequest $request): PaginatedCollection => new PaginatedCollection(
            new Page([['name' => 'only']], null, $request->pagination()),
            NamedItemResource::class,
        ));

        $response = $this->getJson('/api/v1/testing/no-total');

        $response->assertOk()->assertExactJson([
            'data' => [['name' => 'only', 'note' => null]],
            'meta' => ['limit' => 20, 'offset' => 0],
        ]);
    }


    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->get(self::URI, static function (PaginatedListRequest $request): PaginatedCollection {
            $pageRequest = $request->pagination();
            $items = array_map(static fn (int $index): array => ['name' => 'item-'.$index], range(1, 45));

            return new PaginatedCollection(
                new Page(array_slice($items, $pageRequest->offset, $pageRequest->limit), count($items), $pageRequest),
                NamedItemResource::class,
            );
        });
    }
}
