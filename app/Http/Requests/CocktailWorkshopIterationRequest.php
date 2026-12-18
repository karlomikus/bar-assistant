<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CocktailWorkshopIterationRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tasting_notes' => 'nullable|string|max:65535',
            'rating' => ['nullable', 'numeric', 'min:0.5', 'max:5',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (!is_numeric($value)) {
                        return;
                    }

                    if (fmod((float) $value * 2, 1.0) !== 0.0) {
                        $fail('The rating field must be on a 0.5 step.');
                    }
                },
            ],
        ];
    }
}
