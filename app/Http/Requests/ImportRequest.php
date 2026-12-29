<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Kami\Cocktail\External\Import\DuplicateActionsEnum;

class ImportRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($source = $this->input('source'))) {
            $this->merge(['source' => json_decode($source, true)]);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $rules = [
            'source' => 'required|array',
            'source.name' => 'required|string',
            'source.instructions' => 'required|string',
            'source.abv' => 'nullable|numeric',
            'source.tags' => 'sometimes|array|list',
            'source.tags.*' => 'string',
            'source.images' => 'sometimes|array|list',
            'source.images.*' => 'array',
            'source.images.*.uri' => 'nullable|string',
            'source.images.*.copyright' => 'nullable|string',
            'source.images.*.placeholder_hash' => 'nullable|string',
            'source.ingredients' => 'sometimes|array|list',
            'source.ingredients.*' => 'array',
            'source.ingredients.*.name' => 'required|string',
            'source.ingredients.*.amount' => 'required|numeric|min:0',
            'source.ingredients.*.amount_max' => 'nullable|numeric|min:0',
            'source.ingredients.*.units' => 'required|string',
            'source.ingredients.*.optional' => 'sometimes|boolean',
            'source.ingredients.*.note' => 'nullable|string',
            'source.ingredients.*.substitutes' => 'sometimes|array|list',
            'source.ingredients.*.substitutes.*.name' => 'required|string',
            'source.ingredients.*.substitutes.*.amount' => 'nullable|numeric|min:0',
            'source.ingredients.*.substitutes.*.amount_max' => 'nullable|numeric|min:0',
            'source.ingredients.*.substitutes.*.units' => 'nullable|string',
            'duplicate_actions' => Rule::enum(DuplicateActionsEnum::class),
        ];
        foreach (['description', 'source', 'created_at', 'garnish', 'glass', 'method', 'author', 'origin_bar'] as $field) {
            $rules["source.$field"] = 'nullable|string';
        }
        return $rules;
    }
}
