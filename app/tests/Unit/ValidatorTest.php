<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Validation\ValidationException;
use App\Http\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testValidDataPassesAndCastsIntsAndTrimsStrings(): void
    {
        $validated = Validator::validate(
            [
                'name'                  => '  Иван  ',
                'email'                 => ' ivan@example.com ',
                'password'              => 'secret123',
                'password_confirmation' => 'secret123',
                'position'              => '2',
                'description'           => '   ',
                'due_date'              => '2026-12-31',
            ],
            [
                'name'        => 'required|string|min:2|max:50',
                'email'       => 'required|email',
                'password'    => 'required|min:6|confirmed',
                'position'    => 'required|int|gte:0',
                'description' => 'nullable|string|max:500',
                'due_date'    => 'nullable|date',
            ]
        );

        $this->assertSame('Иван', $validated['name']);
        $this->assertSame('ivan@example.com', $validated['email']);
        $this->assertSame(2, $validated['position']);
        $this->assertNull($validated['description']);
        $this->assertSame('2026-12-31', $validated['due_date']);
    }

    public function testInvalidDataThrowsValidationExceptionWithFieldErrors(): void
    {
        try {
            Validator::validate(
                [
                    'email'                 => 'not-an-email',
                    'password'              => '123',
                    'password_confirmation' => '456',
                    'position'              => -1,
                ],
                [
                    'name'     => 'required',
                    'email'    => 'required|email',
                    'password' => 'required|min:6|confirmed',
                    'position' => 'required|int|gte:0',
                ]
            );
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('name', $errors);
            $this->assertArrayHasKey('email', $errors);
            $this->assertArrayHasKey('password', $errors);
            $this->assertArrayHasKey('position', $errors);
            $this->assertSame(422, $e->getCode());
        }
    }
}
