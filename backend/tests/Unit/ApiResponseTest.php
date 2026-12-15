<?php

namespace Tests\Unit;

use App\Support\ApiResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_success_returns_standard_envelope(): void
    {
        $response = ApiResponse::success(['id' => 1], 'Created', 201);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame([
            'success' => true,
            'message' => 'Created',
            'data' => ['id' => 1],
        ], $response->getData(true));
    }

    public function test_paginated_adds_meta_contract(): void
    {
        $paginator = new LengthAwarePaginator(
            items: [['id' => 1]],
            total: 25,
            perPage: 10,
            currentPage: 2,
        );

        $response = ApiResponse::paginated($paginator, [['id' => 1]]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([
            'success' => true,
            'message' => __('api.success'),
            'data' => [['id' => 1]],
            'meta' => [
                'current_page' => 2,
                'last_page' => 3,
                'per_page' => 10,
                'total' => 25,
            ],
        ], $response->getData(true));
    }

    public function test_error_includes_errors_when_present(): void
    {
        $response = ApiResponse::error('Invalid', ['email' => ['Required']], 422);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'message' => 'Invalid',
            'errors' => ['email' => ['Required']],
        ], $response->getData(true));
    }

    public function test_error_omits_errors_key_when_empty(): void
    {
        $response = ApiResponse::error('Not found', status: 404);

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'message' => 'Not found',
        ], $response->getData(true));
    }
}
