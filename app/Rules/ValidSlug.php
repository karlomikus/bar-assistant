<?php

declare(strict_types=1);

namespace Kami\Cocktail\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidSlug implements ValidationRule
{
    private const string PATTERN = '/^[a-zA-Z0-9]+(?:[-_][a-zA-Z0-9]+)*$/';

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (!is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            $fail('Slug must contain only alphanumeric characters, hyphens and underscores');
        }
    }
}
