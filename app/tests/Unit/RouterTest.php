<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Exceptions\HttpException;
use App\Http\Responses\JsonResponse;
use App\Http\Validation\ValidationException;
use App\Routing\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testMatchesParameterizedRoutesAndHttpMethods(): void
    {
        $router = new Router();
        $router->put('/api/items/{id}', [StubController::class, 'update']);

        $response = $router->handle('PUT', '/api/items/42', ['title' => 'Updated']);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['id' => '42', 'title' => 'Updated'], $response->getPayload());
    }

    public function testReturns404JsonForUnknownRoute(): void
    {
        $router = new Router();

        $response = $router->handle('GET', '/api/unknown');

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('error', $response->getPayload()['status']);
    }

    public function testHandlesOptionsCorsPreflight(): void
    {
        $_SERVER['HTTP_ORIGIN'] = 'http://localhost:5173';
        $router = new Router();

        $response = $router->handle('OPTIONS', '/api/boards');

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(204, $response->getStatusCode());
        $headers = $response->getHeaders();
        $this->assertSame('http://localhost:5173', $headers['Access-Control-Allow-Origin']);
        $this->assertSame('true', $headers['Access-Control-Allow-Credentials']);

        unset($_SERVER['HTTP_ORIGIN']);
    }

    public function testConvertsValidationAndHttpExceptionsToJson(): void
    {
        $router = new Router();
        $router
            ->post('/api/validate', [StubController::class, 'failValidation'])
            ->get('/api/secret', [StubController::class, 'failAuth']);

        $valResp = $router->handle('POST', '/api/validate');
        $this->assertInstanceOf(JsonResponse::class, $valResp);
        $this->assertSame(422, $valResp->getStatusCode());
        $this->assertArrayHasKey('errors', $valResp->getPayload());

        $authResp = $router->handle('GET', '/api/secret');
        $this->assertInstanceOf(JsonResponse::class, $authResp);
        $this->assertSame(401, $authResp->getStatusCode());
    }
}

final class StubController
{
    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function update(array $params, ?array $data = null): JsonResponse
    {
        return new JsonResponse([
            'id'    => $params['id'] ?? null,
            'title' => $data['title'] ?? null,
        ]);
    }

    public function failValidation(): JsonResponse
    {
        throw new ValidationException(['title' => 'Обязательно']);
    }

    public function failAuth(): JsonResponse
    {
        throw HttpException::unauthorized();
    }
}
