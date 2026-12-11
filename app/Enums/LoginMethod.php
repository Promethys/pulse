<?php

declare(strict_types=1);

namespace App\Enums;

enum LoginMethod: string
{
    case Password = 'password';
    case Passkey = 'passkey';
    case Google = 'google';
    case Github = 'github';

    public static function fromCookie(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }
}
