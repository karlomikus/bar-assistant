<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CocktailWorkshopAnalyzeRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cocktail_method_id' => 'nullable|integer',
            'glass_id' => 'nullable|integer',
            'only_bar_shelf' => 'boolean',
            'similar_limit' => 'integer|min:1|max:50',
            'suggestions_limit' => 'integer|min:1|max:100',
            'ingredients' => 'array',
            'ingredients.*.ingredient_id' => 'nullable|integer',
            'ingredients.*.amount' => 'required_with:ingredients.*.units|numeric|min:0',
            'ingredients.*.units' => 'required|string|max:30',
            'ingredients.*.sort' => 'integer|min:0',
            'ingredients.*.optional' => 'boolean',
            'ingredients.*.note' => 'nullable|string|max:255',
        ];
    }
}
