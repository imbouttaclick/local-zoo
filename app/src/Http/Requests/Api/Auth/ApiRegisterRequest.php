<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Auth;

use App\Auth\AuthService;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Http\Validation\ValidationException;
use App\Models\User;

final class ApiRegisterRequest extends AbstractRequest
{
    protected function rules(): array
    {
        $rules = [
            'name'     => 'required|string|min:2|max:100',
            'email'    => 'required|email|max:150',
            'password' => 'required|string|min:6|max:100',
        ];

        if ($this->has('password_confirmation')) {
            $rules['password'] .= '|confirmed';
        }

        return $rules;
    }

    protected function validateLogic(): void
    {
        $email = mb_strtolower((string) $this->get('email'));
        if (User::where('email', $email)->exists()) {
            throw new ValidationException([
                'email' => 'Пользователь с таким email уже зарегистрирован.',
            ]);
        }
    }

    protected function handle(): AbstractResponse
    {
        $user = AuthService::register(
            (string) $this->get('name'),
            mb_strtolower((string) $this->get('email')),
            (string) $this->get('password')
        );

        return new JsonResponse([
            'status'  => 'ok',
            'message' => 'Регистрация прошла успешно.',
            'data'    => [
                'user' => $user->toArray(),
            ],
        ], 201);
    }
}
