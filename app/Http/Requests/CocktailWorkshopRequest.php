<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CocktailWorkshopRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'notes' => 'nullable|string|max:65535',
            'cocktail_method_id' => 'nullable|integer',
            'glass_id' => 'nullable|integer',
            'parent_cocktail_id' => 'nullable|integer',
            'template_key' => 'nullable|string|max:100',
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
