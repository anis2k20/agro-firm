<?php

namespace Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApiJsonErrorsTest extends TestCase
{
    public function test_unknown_api_route_returns_404_json_contract(): void
    {
        $response = $this->getJson('/api/v1/does-not-exist');

        $response->assertNotFound()
            ->assertExactJsonStructure(['success', 'message'])
            ->assertJson([
                'success' => false,
                'message' => __('api.not_found'),
            ]);
    }

    public function test_unauthenticated_api_request_returns_401_json_contract(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertUnauthorized()
            ->assertExactJsonStructure(['success', 'message'])
            ->assertJson([
                'success' => false,
                'message' => __('api.unauthenticated'),
            ]);
    }

    public function test_validation_exception_returns_422_json_contract(): void
    {
        $request = Request::create('/api/v1/test', 'POST');
        $exception = ValidationException::withMessages([
            'name' => ['The name field is required.'],
        ]);

        $response = app(ExceptionHandler::class)->render($request, $exception);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'message' => __('api.validation_failed'),
            'errors' => [
                'name' => ['The name field is required.'],
            ],
        ], $response->getData(true));
    }

    public function test_authentication_exception_returns_401_json_contract(): void
    {
        $request = Request::create('/api/v1/test', 'GET');
        $exception = new AuthenticationException;

        $response = app(ExceptionHandler::class)->render($request, $exception);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'message' => __('api.unauthenticated'),
        ], $response->getData(true));
    }

    public function test_authorization_exception_returns_403_json_contract(): void
    {
        $request = Request::create('/api/v1/test', 'GET');
        $exception = new AuthorizationException('This action is unauthorized.');

        $response = app(ExceptionHandler::class)->render($request, $exception);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame([
            'success' => false,
            'message' => __('api.forbidden'),
        ], $response->getData(true));
    }

    public function test_throttle_exception_returns_429_json_contract(): void
    {
        $request = Request::create('/api/v1/test', 'GET');
        $exception = new ThrottleRequestsException('Too Many Attempts.', null, ['Retry-After' => '60']);

        $response = app(ExceptionHandler::class)->render($request, $exception);

        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame('60', $response->headers->get('Retry-After'));
        $this->assertSame([
            'success' => false,
            'message' => __('api.too_many_requests'),
        ], $response->getData(true));
    }
}
