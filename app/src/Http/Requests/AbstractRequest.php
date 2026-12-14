<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Auth\AuthService;
use App\Http\Exceptions\HttpException;
use App\Http\Responses\AbstractResponse;
use App\Http\Validation\Validator;
use App\Models\User;

abstract class AbstractRequest
{
    /** @var array<string, mixed> */
    protected array $rawData;

    /** @var array<string, string> */
    protected array $routeParams;

    /** @var array<string, mixed> */
    protected array $validatedData = [];

    /**
     * @param array<string, mixed>|null $data
     * @param array<string, string> $routeParams
     */
    public function __construct(?array $data = null, array $routeParams = [])
    {
        $this->routeParams = $routeParams;

        if ($data !== null) {
            $this->rawData = $data;
        } else {
            $json = json_decode(file_get_contents('php://input') ?: '', true);
            $this->rawData = array_merge($_GET, $_POST, is_array($json) ? $json : []);
        }
    }

    /**
     * Правила валидации входных параметров.
     * @return array<string, string>
     */
    abstract protected function rules(): array;

    /**
     * Проверка авторизации / прав доступа до валидации параметров.
     */
    protected function authorize(): void
    {
    }

    /**
     * Дополнительная проверка бизнес-логики (переопределяется при необходимости).
     */
    protected function validateLogic(): void
    {
    }

    /**
     * Выполнение полезной нагрузки запроса.
     */
    abstract protected function handle(): AbstractResponse;

    /**
     * Полный пайплайн: авторизация -> валидация параметров -> проверка логики -> выполнение.
     */
    public function execute(): AbstractResponse
    {
        $this->authorize();
        $this->validatedData = Validator::validate($this->rawData, $this->rules());
        $this->validateLogic();

        return $this->handle();
    }

    protected function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->validatedData)) {
            return $this->validatedData[$key];
        }

        if (array_key_exists($key, $this->rawData)) {
            return $this->rawData[$key];
        }

        return $default;
    }

    protected function has(string $key): bool
    {
        return array_key_exists($key, $this->rawData);
    }

    protected function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    protected function intParam(string $key): int
    {
        $raw = $this->routeParams[$key] ?? null;
        if ($raw === null || filter_var($raw, FILTER_VALIDATE_INT) === false || (int) $raw <= 0) {
            throw HttpException::notFound('Некорректный идентификатор ресурса.');
        }

        return (int) $raw;
    }

    protected function requireAuth(): User
    {
        $user = AuthService::user();
        if ($user === null) {
            throw HttpException::unauthorized();
        }

        return $user;
    }

    /** @return array<string, mixed> */
    protected function validated(): array
    {
        return $this->validatedData;
    }
}
