<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Auth;

use App\Auth\AuthService;
use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Models\User;

final class ApiLoginRequest extends AbstractRequest
{
    private ?User $authenticatedUser = null;

    protected function rules(): array
    {
        return [
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ];
    }

    protected function validateLogic(): void
    {
        $email = mb_strtolower((string) $this->get('email'));
        $password = (string) $this->get('password');

        $user = User::where('email', $email)->first();
        if ($user === null || !password_verify($password, (string) $user->password_hash)) {
            throw HttpException::unauthorized('Неверный email или пароль.');
        }

        $this->authenticatedUser = $user;
    }

    protected function handle(): AbstractResponse
    {
        if ($this->authenticatedUser !== null) {
            AuthService::loginUser($this->authenticatedUser);
        }

        return new JsonResponse([
            'status'  => 'ok',
            'message' => 'Авторизация прошла успешно.',
            'data'    => [
                'user' => $this->authenticatedUser?->toArray(),
            ],
        ], 200);
    }
}
