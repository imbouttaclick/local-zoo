<?php

declare(strict_types=1);

namespace App\Routing;

use App\Http\Exceptions\HttpException;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Http\Validation\ValidationException;
use App\Log;
use ReflectionMethod;

final class Router
{
    /**
     * @var array<string, list<array{
     *     path: string,
     *     regex: string,
     *     handler: array{0: class-string, 1: string}
     * }>>
     */
    private array $routes = [];

    /** @param array{0: class-string, 1: string} $handler */
    public function get(string $path, array $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function post(string $path, array $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function put(string $path, array $handler): self
    {
        return $this->addRoute('PUT', $path, $handler);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function patch(string $path, array $handler): self
    {
        return $this->addRoute('PATCH', $path, $handler);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function delete(string $path, array $handler): self
    {
        return $this->addRoute('DELETE', $path, $handler);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function options(string $path, array $handler): self
    {
        return $this->addRoute('OPTIONS', $path, $handler);
    }

    /** @param array{0: class-string, 1: string} $handler */
    public function addRoute(string $method, string $path, array $handler): self
    {
        $method = strtoupper($method);
        $normalized = $this->normalize($path);
        $regex = $this->compileRegex($normalized);

        $this->routes[$method][] = [
            'path'    => $normalized,
            'regex'   => $regex,
            'handler' => $handler,
        ];

        return $this;
    }

    /**
     * Обрабатывает запрос и возвращает объект ответа (удобно для модульного тестирования).
     *
     * @param array<string, mixed>|null $requestData Переопределение входных данных (для тестов)
     */
    public function handle(string $method, string $uri, ?array $requestData = null): ?AbstractResponse
    {
        $method = strtoupper($method);
        $path = $this->normalize((string) parse_url($uri, PHP_URL_PATH));
        $isApi = $this->isApiPath($path);
        $corsHeaders = $isApi ? $this->buildCorsHeaders() : [];

        if ($isApi && $method === 'OPTIONS') {
            return new JsonResponse([], 204, $corsHeaders);
        }

        $matched = $this->match($method, $path);
        if ($matched === null) {
            return $this->attachHeaders(new JsonResponse([
                'status'  => 'error',
                'message' => "Маршрут [{$method} {$path}] не найден",
            ], 404), $corsHeaders);
        }

        [$controllerClass, $action] = $matched['handler'];
        $params = $matched['params'];

        try {
            $controller = new $controllerClass();
            $reflection = new ReflectionMethod($controller, $action);
            $paramCount = $reflection->getNumberOfParameters();

            if ($paramCount >= 2) {
                $response = $controller->$action($params, $requestData);
            } elseif ($paramCount === 1) {
                $response = $controller->$action($params);
            } else {
                $response = $controller->$action();
            }

            if ($response instanceof AbstractResponse) {
                return $this->attachHeaders($response, $corsHeaders);
            }

            return null;
        } catch (ValidationException $e) {
            return $this->attachHeaders(new JsonResponse([
                'status'  => 'error',
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422), $corsHeaders);
        } catch (HttpException $e) {
            $payload = [
                'status'  => 'error',
                'message' => $e->getMessage(),
            ];
            if ($e->getErrors() !== []) {
                $payload['errors'] = $e->getErrors();
            }

            return $this->attachHeaders(new JsonResponse($payload, $e->getStatusCode()), $corsHeaders);
        } catch (\Throwable $e) {
            Log::error('Unhandled router exception', [
                'method'    => $method,
                'path'      => $path,
                'exception' => $e->getMessage(),
            ]);

            return $this->attachHeaders(new JsonResponse([
                'status'  => 'error',
                'message' => 'Внутренняя ошибка сервера.',
            ], 500), $corsHeaders);
        }
    }

    public function dispatch(string $method, string $uri): void
    {
        $response = $this->handle($method, $uri);
        if ($response instanceof AbstractResponse) {
            $response->send();
        }
    }

    /**
     * @return array{handler: array{0: class-string, 1: string}, params: array<string, string>}|null
     */
    private function match(string $method, string $path): ?array
    {
        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $path, $matches) === 1) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }

                return [
                    'handler' => $route['handler'],
                    'params'  => $params,
                ];
            }
        }

        return null;
    }

    private function compileRegex(string $normalizedPath): string
    {
        $pattern = preg_replace(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            '(?P<$1>[^/]+)',
            $normalizedPath
        );

        return '#^' . $pattern . '$#';
    }

    private function normalize(string $path): string
    {
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '//' ? '/' : $trimmed;
    }

    private function isApiPath(string $path): bool
    {
        return $path === '/api' || str_starts_with($path, '/api/');
    }

    /** @return array<string, string> */
    private function buildCorsHeaders(): array
    {
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        $allowedOrigins = [
            'http://localhost:5173',
            'http://127.0.0.1:5173',
            'http://localhost:3000',
            'http://127.0.0.1:3000',
            'http://localhost:8080',
            'http://127.0.0.1:8080',
        ];

        $headers = [
            'Access-Control-Allow-Methods'     => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            'Access-Control-Allow-Headers'     => 'Content-Type, Accept, X-Requested-With',
            'Access-Control-Allow-Credentials' => 'true',
        ];

        if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
            $headers['Access-Control-Allow-Origin'] = $origin;
            $headers['Vary'] = 'Origin';
        }

        return $headers;
    }

    /** @param array<string, string> $headers */
    private function attachHeaders(AbstractResponse $response, array $headers): AbstractResponse
    {
        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }
}
