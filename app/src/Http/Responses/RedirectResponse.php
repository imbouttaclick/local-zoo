<?php

declare(strict_types=1);

namespace App\Http\Responses;

final class RedirectResponse extends AbstractResponse
{
    private string $url;

    public function __construct(string $url, int $statusCode = 302)
    {
        parent::__construct($statusCode, ['Location' => $url]);
        $this->url = $url;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function send(): void
    {
        $this->sendHeaders();
    }
}
