<?php

declare(strict_types=1);

namespace App\Http\Responses;

final class JsonResponse extends AbstractResponse
{
    /** @var array<string, mixed> */
    private array $payload;

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     */
    public function __construct(array $payload, int $statusCode = 200, array $headers = [])
    {
        parent::__construct(
            $statusCode,
            array_merge(['Content-Type' => 'application/json; charset=utf-8'], $headers)
        );
        $this->payload = $payload;
    }

    /** @return array<string, mixed> */
    public function getPayload(): array
    {
        return $this->payload;
    }

    public function send(): void
    {
        $this->sendHeaders();
        if ($this->statusCode === 204) {
            return;
        }
        echo json_encode($this->payload, JSON_UNESCAPED_UNICODE);
    }
}
