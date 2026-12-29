<?php

declare(strict_types=1);

namespace Kami\Cocktail\Rules;

use Closure;
use BarAssistant\Domain\Common\Slug;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidSlug implements ValidationRule
{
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

        if (!is_string($value) || !Slug::isValid($value)) {
            $fail(__('Slug must contain only alphanumeric characters, hyphens and underscores'));
        } elseif (ctype_digit($value)) {
            $fail(__('Numeric URLs are reserved for database IDs.'));
        }
    }
}
