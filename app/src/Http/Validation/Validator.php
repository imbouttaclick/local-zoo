<?php

declare(strict_types=1);

namespace App\Http\Validation;

use DateTimeImmutable;

final class Validator
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules Пример: ['email' => 'required|email|max:150', 'position' => 'int|gte:0']
     * @return array<string, mixed> Очищенные данные
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $ruleString) {
            $present = array_key_exists($field, $data);
            $rawValue = $present ? $data[$field] : null;
            $value = is_string($rawValue) ? trim($rawValue) : $rawValue;
            $ruleList = array_filter(explode('|', $ruleString), static fn (string $r): bool => $r !== '');
            $isNullable = in_array('nullable', $ruleList, true);

            if ($isNullable && $value === '') {
                $value = null;
            }

            foreach ($ruleList as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }

                if ($rule === 'required' && ($value === null || $value === '')) {
                    $errors[$field] = "Поле «{$field}» обязательно для заполнения.";
                    break;
                }

                if ($value === null || $value === '') {
                    continue;
                }

                if ($rule === 'string' && !is_string($value)) {
                    $errors[$field] = "Поле «{$field}» должно быть строкой.";
                    break;
                }

                if ($rule === 'email' && (!is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false)) {
                    $errors[$field] = "Поле «{$field}» должно быть корректным email.";
                    break;
                }

                if ($rule === 'int' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $errors[$field] = "Поле «{$field}» должно быть целым числом.";
                    break;
                }

                if (str_starts_with($rule, 'gte:')) {
                    $bound = (int) substr($rule, 4);
                    if (!is_numeric($value) || (int) $value < $bound) {
                        $errors[$field] = "Поле «{$field}» должно быть не меньше {$bound}.";
                        break;
                    }
                }

                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (mb_strlen((string) $value) < $min) {
                        $errors[$field] = "Поле «{$field}» должно содержать минимум {$min} символов.";
                        break;
                    }
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (mb_strlen((string) $value) > $max) {
                        $errors[$field] = "Поле «{$field}» должно содержать максимум {$max} символов.";
                        break;
                    }
                }

                if ($rule === 'date') {
                    if (!is_string($value) || self::parseDate($value) === null) {
                        $errors[$field] = "Поле «{$field}» должно быть корректной датой (ISO 8601 или YYYY-MM-DD).";
                        break;
                    }
                }

                if ($rule === 'confirmed') {
                    $confirmValue = trim((string) ($data[$field . '_confirmation'] ?? ''));
                    if ((string) $value !== $confirmValue) {
                        $errors[$field] = "Подтверждение поля «{$field}» не совпадает.";
                        break;
                    }
                }
            }

            if (!isset($errors[$field])) {
                if ($value !== null && in_array('int', $ruleList, true)) {
                    $validated[$field] = (int) $value;
                } else {
                    $validated[$field] = $value;
                }
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $validated;
    }

    private static function parseDate(string $value): ?DateTimeImmutable
    {
        try {
            return new DateTimeImmutable($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
