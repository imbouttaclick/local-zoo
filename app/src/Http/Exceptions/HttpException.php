<?php

declare(strict_types=1);

namespace App\Http\Exceptions;

use RuntimeException;

final class HttpException extends RuntimeException
{
    private int $statusCode;

    /** @var array<string, string> */
    private array $errors;

    /** @param array<string, string> $errors */
    public function __construct(string $message, int $statusCode = 400, array $errors = [])
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->errors = $errors;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /** @return array<string, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public static function unauthorized(string $message = 'Требуется авторизация.'): self
    {
        return new self($message, 401);
    }

    public static function forbidden(string $message = 'Доступ запрещён.'): self
    {
        return new self($message, 403);
    }

    public static function notFound(string $message = 'Ресурс не найден.'): self
    {
        return new self($message, 404);
    }

    public static function conflict(string $message = 'Конфликт данных.'): self
    {
        return new self($message, 409);
    }
}
