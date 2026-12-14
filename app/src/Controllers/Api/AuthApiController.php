<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Auth\AuthService;
use App\Controllers\AbstractController;
use App\Http\Requests\Api\Auth\ApiLoginRequest;
use App\Http\Requests\Api\Auth\ApiRegisterRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;

final class AuthApiController extends AbstractController
{
    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function register(array $params = [], ?array $data = null): AbstractResponse
    {
        return (new ApiRegisterRequest($data, $params))->execute();
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function login(array $params = [], ?array $data = null): AbstractResponse
    {
        return (new ApiLoginRequest($data, $params))->execute();
    }

    public function logout(): JsonResponse
    {
        AuthService::logout();

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $cookieParams = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $cookieParams['path'],
                $cookieParams['domain'],
                $cookieParams['secure'],
                $cookieParams['httponly']
            );
        }

        return $this->apiSuccess(null, 200, 'Вы успешно вышли из системы.');
    }

    public function me(): JsonResponse
    {
        $user = $this->requireAuth();

        return $this->apiSuccess([
            'user' => $user->toArray(),
        ]);
    }
}
