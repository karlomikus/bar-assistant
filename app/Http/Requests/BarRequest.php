<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Requests;

use Illuminate\Validation\Rule;
use Kami\Cocktail\Rules\ValidCurrency;
use Kami\Cocktail\External\BarOptionsEnum;
use Illuminate\Foundation\Http\FormRequest;
use Kami\Cocktail\Models\Enums\BarStatusEnum;
use BarAssistant\Domain\Bar\StandardDrinkRegion;

class BarRequest extends FormRequest
{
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
        return [
            'name' => 'required',
            'enable_invites' => 'boolean',
            'academy_enabled' => 'boolean',
            'options' => [
                Rule::enum(BarOptionsEnum::class),
                'nullable',
            ],
            'default_units' => 'string',
            'default_currency' => ['nullable', 'size:3', new ValidCurrency()],
            'standard_drink_region' => [
                'nullable',
                Rule::enum(StandardDrinkRegion::class),
            ],
            'default_lang' => 'string',
            'status' => [
                Rule::enum(BarStatusEnum::class),
                'nullable',
            ],
            'images' => 'array|max:1',
            'images.*' => 'integer',
        ];
    }
}
