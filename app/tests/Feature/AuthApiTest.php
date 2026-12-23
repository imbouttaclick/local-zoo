<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;

final class AuthApiTest extends FeatureTestCase
{
    public function testGuestReceives401OnMeEndpoint(): void
    {
        $response = $this->jsonRequest('GET', '/api/auth/me');

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('error', $response->getPayload()['status']);
    }

    public function testRegisterCreatesUserAndHidesPasswordHash(): void
    {
        $response = $this->jsonRequest('POST', '/api/auth/register', [
            'name'                  => 'Анна Иванова',
            'email'                 => 'ANNA@Example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertSame(201, $response->getStatusCode());
        $user = $response->getPayload()['data']['user'];
        $this->assertSame('Анна Иванова', $user['name']);
        $this->assertSame('anna@example.com', $user['email']);
        $this->assertArrayNotHasKey('password_hash', $user);
    }

    /**
     * @param array<string, mixed> $payload
     * @param list<string> $expectedErrorFields
     */
    #[DataProvider('invalidRegisterPayloadProvider')]
    public function testRegisterRejectsInvalidPayload(array $payload, array $expectedErrorFields): void
    {
        $response = $this->jsonRequest('POST', '/api/auth/register', $payload);

        $this->assertSame(422, $response->getStatusCode());
        $errors = $response->getPayload()['errors'] ?? [];
        foreach ($expectedErrorFields as $field) {
            $this->assertArrayHasKey($field, $errors);
        }
    }

    /** @return array<string, array{0: array<string, mixed>, 1: list<string>}> */
    public static function invalidRegisterPayloadProvider(): array
    {
        return [
            'empty payload' => [
                [],
                ['name', 'email', 'password'],
            ],
            'short name' => [
                ['name' => 'A', 'email' => 'a@example.com', 'password' => 'password123'],
                ['name'],
            ],
            'invalid email' => [
                ['name' => 'Анна', 'email' => 'not-an-email', 'password' => 'password123'],
                ['email'],
            ],
            'short password' => [
                ['name' => 'Анна', 'email' => 'a@example.com', 'password' => '123'],
                ['password'],
            ],
            'password confirmation mismatch' => [
                [
                    'name'                  => 'Анна',
                    'email'                 => 'a@example.com',
                    'password'              => 'password123',
                    'password_confirmation' => 'different123',
                ],
                ['password'],
            ],
        ];
    }

    public function testRegisterRejectsDuplicateEmail(): void
    {
        $this->createUser('dup@example.com');

        $response = $this->jsonRequest('POST', '/api/auth/register', [
            'name'     => 'Другой пользователь',
            'email'    => 'dup@example.com',
            'password' => 'password123',
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey('email', $response->getPayload()['errors']);
    }

    public function testLoginAuthenticatesValidUser(): void
    {
        $this->createUser('login@example.com', 'Иван', 'secret123');

        $response = $this->jsonRequest('POST', '/api/auth/login', [
            'email'    => 'login@example.com',
            'password' => 'secret123',
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('login@example.com', $response->getPayload()['data']['user']['email']);
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidLoginProvider')]
    public function testLoginFailsForInvalidCredentialsOrFormat(array $payload, int $expectedStatus): void
    {
        $this->createUser('real@example.com', 'Реальный', 'correct123');

        $response = $this->jsonRequest('POST', '/api/auth/login', $payload);

        $this->assertSame($expectedStatus, $response->getStatusCode());
    }

    /** @return array<string, array{0: array<string, mixed>, 1: int}> */
    public static function invalidLoginProvider(): array
    {
        return [
            'wrong password'    => [['email' => 'real@example.com', 'password' => 'wrongpass'], 401],
            'unknown email'     => [['email' => 'ghost@example.com', 'password' => 'correct123'], 401],
            'malformed email'   => [['email' => 'bad-email', 'password' => 'correct123'], 422],
            'missing password'  => [['email' => 'real@example.com'], 422],
        ];
    }

    public function testMeReturnsCurrentAuthenticatedUser(): void
    {
        $user = $this->actingAs($this->createUser('me@example.com', 'Профиль'));

        $response = $this->jsonRequest('GET', '/api/auth/me');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($user->id, $response->getPayload()['data']['user']['id']);
        $this->assertSame('Профиль', $response->getPayload()['data']['user']['name']);
    }

    public function testLogoutClearsAuthenticationState(): void
    {
        $this->actingAs($this->createUser('out@example.com'));

        $logout = $this->jsonRequest('POST', '/api/auth/logout');
        $this->assertSame(200, $logout->getStatusCode());

        $meAfter = $this->jsonRequest('GET', '/api/auth/me');
        $this->assertSame(401, $meAfter->getStatusCode());
    }
}
