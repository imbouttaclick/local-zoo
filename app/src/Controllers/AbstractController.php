<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthService;
use App\Http\Exceptions\HttpException;
use App\Http\Responses\JsonResponse;
use App\Http\Responses\RedirectResponse;
use App\Http\Responses\ViewResponse;
use App\Models\User;

abstract class AbstractController
{
    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    protected function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    protected function requireAuth(): User
    {
        $user = AuthService::user();
        if ($user === null) {
            throw HttpException::unauthorized();
        }

        return $user;
    }

    /** @param array<string, mixed> $data */
    protected function view(string $viewName, array $data = [], int $statusCode = 200): ViewResponse
    {
        return new ViewResponse($viewName, $data, $statusCode);
    }

    /** @param array<string, mixed> $data */
    protected function render(string $viewName, array $data = [], int $statusCode = 200): void
    {
        $this->view($viewName, $data, $statusCode)->send();
    }

    /** @param array<string, mixed> $payload */
    protected function json(array $payload, int $statusCode = 200): JsonResponse
    {
        return new JsonResponse($payload, $statusCode);
    }

    protected function apiSuccess(mixed $data = null, int $statusCode = 200, ?string $message = null): JsonResponse
    {
        $payload = ['status' => 'ok'];
        if ($message !== null) {
            $payload['message'] = $message;
        }
        if ($data !== null) {
            $payload['data'] = $data;
        }

        return $this->json($payload, $statusCode);
    }

    /** @param array<string, string> $errors */
    protected function apiError(string $message, int $statusCode = 400, array $errors = []): JsonResponse
    {
        $payload = [
            'status'  => 'error',
            'message' => $message,
        ];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return $this->json($payload, $statusCode);
    }

    protected function redirect(string $url, int $statusCode = 302): RedirectResponse
    {
        return new RedirectResponse($url, $statusCode);
    }
}
