<?php

namespace App\Support;

class CsvSanitizer
{
    public static function sanitize(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return preg_match('/\A[=+\-@\t\r]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
