<?php

declare(strict_types=1);

namespace app\utils;

class Helpers
{
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
