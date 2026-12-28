<?php

namespace App\Support;

/**
 * The rules every local password meets, with the messages people see.
 */
final class Passwords
{
    public const MIN = 12;

    /**
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['required', 'string', 'min:'.self::MIN, 'max:1000'];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $attribute = 'password'): array
    {
        return [
            "{$attribute}.required" => 'Enter a password.',
            "{$attribute}.min" => 'The password must be at least '.self::MIN.' characters.',
            "{$attribute}.max" => 'The password must be at most 1000 characters.',
        ];
    }
}
