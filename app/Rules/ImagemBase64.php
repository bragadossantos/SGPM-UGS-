<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ImagemBase64 implements ValidationRule
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! preg_match('/\Adata:image\/(?:jpeg|png|webp);base64,([A-Za-z0-9+\/]+={0,2})\z/', $value, $matches)) {
            $fail('A imagem deve ser JPEG, PNG ou WebP em base64.');

            return;
        }

        $payload = $matches[1];
        if (strlen($payload) > (int) ceil(self::MAX_BYTES / 3) * 4) {
            $fail('A imagem não pode exceder 2 MB.');

            return;
        }

        $decoded = base64_decode($payload, true);
        if ($decoded === false) {
            $fail('A imagem deve conter base64 válido.');

            return;
        }

        if (strlen($decoded) > self::MAX_BYTES) {
            $fail('A imagem não pode exceder 2 MB.');
        }
    }
}
