<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Translation\PotentiallyTranslatedString;

class ProfileImageUrl implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $localImage = is_string($value)
            && preg_match('~^/storage/(?:[a-z0-9_-]+/)*[a-z0-9_.-]+\.(?:jpe?g|png|webp)$~iD', $value);
        $httpsImage = is_string($value) && Str::isUrl($value, ['https'])
            && str_contains((string) parse_url($value, PHP_URL_HOST), '.')
            && parse_url($value, PHP_URL_USER) === null
            && parse_url($value, PHP_URL_PASS) === null;

        if (! $localImage && ! $httpsImage) {
            $fail('Gunakan URL HTTPS dengan domain lengkap atau gambar hasil unggahan (JPEG, PNG, WebP).');
        }
    }
}
