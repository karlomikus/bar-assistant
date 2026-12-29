<?php

declare(strict_types=1);

namespace Kami\Cocktail\Knowledge;

use Illuminate\Validation\Rule;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class KnowledgeEdits
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function validate(array $input, bool $cocktail, bool $dataPack = false): array
    {
        $fields = $cocktail
            ? ['name', 'description', 'instructions', 'garnish', 'tip']
            : ['name', 'description', 'category', 'uses', 'storage'];
        $rules = [
            'zh' => 'sometimes|nullable|array:' . implode(',', $fields) . ',aliases,flavor',
            'zh.aliases' => 'sometimes|array|list|max:25',
            'zh.aliases.*' => 'required|string|max:160',
            'zh.flavor' => 'sometimes|array|list|max:40',
            'zh.flavor.*' => 'required|string|max:64',
        ];
        foreach ($fields as $field) {
            $rules["zh.$field"] = $field === 'name' ? 'sometimes|required|string|max:255' : 'sometimes|nullable|string|max:16000';
        }

        if (!$cocktail) {
            $rules['zh'] .= ',strength_unverified';
            $rules['zh.strength_unverified'] = 'sometimes|boolean';
        }

        if ($dataPack) {
            if ($cocktail) {
                $rules['practice_water_ml'] = 'sometimes|nullable|numeric|between:0,100000';
            }
            $rules['source_edits'] = 'sometimes|array|list|max:10';
            $rules['source_edits.*'] = [Rule::in(['name', 'description', 'instructions', 'garnish', 'color', 'strength'])];
        }

        if ($cocktail) {
            $rules += [
                'difficulty' => 'sometimes|nullable|integer|between:1,3',
                'steps' => 'sometimes|nullable|array|list|between:1,200',
                'steps.*' => 'array:step,action,ingredient_id,amount,amount_max,units,source,target,tool,duration,ice_kind,ice_ml,description_zh,caution,optional,alternatives',
                'steps.*.action' => ['required', Rule::in(PreparationStep::ACTIONS)],
                'steps.*.step' => 'required|integer|min:1',
                'steps.*.ingredient_id' => 'present|nullable|integer|min:1',
                'steps.*.amount' => 'present|nullable|numeric|min:0',
                'steps.*.amount_max' => 'present|nullable|numeric|min:0',
                'steps.*.units' => 'present|nullable|string|max:50',
                'steps.*.source' => ['present', 'nullable', Rule::in(PreparationStep::CONTAINERS)],
                'steps.*.target' => ['required', Rule::in(PreparationStep::CONTAINERS)],
                'steps.*.tool' => 'present|nullable|string|max:120',
                'steps.*.duration' => 'present|nullable|numeric|between:0.01,86400',
                'steps.*.ice_ml' => 'sometimes|required|numeric|between:0.1,1200',
                'steps.*.ice_kind' => ['sometimes', 'required', 'string', Rule::in(PreparationStep::ICE_KINDS)],
                'steps.*.description_zh' => 'required|string|max:2000',
                'steps.*.caution' => 'present|nullable|string|max:2000',
                'steps.*.optional' => 'present|boolean',
                'steps.*.alternatives' => 'present|array|list|max:15',
                'steps.*.alternatives.*' => 'required|string|max:200',
            ];
        }

        $patch = Validator::make($input, $rules)->validate();
        if (!$patch) {
            throw ValidationException::withMessages(['knowledge' => __('Provide at least one field to edit.')]);
        }

        if (isset($patch['practice_water_ml'])) {
            $patch['practice_water_ml'] = (float) $patch['practice_water_ml'];
        }

        if (isset($patch['difficulty'])) {
            $patch['difficulty'] = (int) $patch['difficulty'];
        }

        if (isset($patch['zh']['strength_unverified'])) {
            $patch['zh']['strength_unverified'] = (bool) $patch['zh']['strength_unverified'];
        }

        if (isset($patch['steps'])) {
            foreach ($patch['steps'] as $i => &$step) {
                $step['step'] = $i + 1;
                $step['optional'] = (bool) $step['optional'];
                if ($step['ingredient_id'] !== null) {
                    $step['ingredient_id'] = (int) $step['ingredient_id'];
                }
                foreach (['amount', 'amount_max', 'duration', 'ice_ml'] as $field) {
                    if (isset($step[$field])) {
                        $step[$field] = (float) $step[$field];
                    }
                }
                if (($step['action'] !== 'ice' || $step['ingredient_id'] !== null) && (isset($step['ice_ml']) || isset($step['ice_kind']))) {
                    $field = isset($step['ice_ml']) ? 'ice_ml' : 'ice_kind';
                    throw ValidationException::withMessages(["steps.$i.$field" => __('Only an ice step without an ingredient may specify practice ice volume or shape.')]);
                }
                $transfer = in_array($step['action'], PreparationStep::TRANSFERS, true);
                $addition = in_array($step['action'], PreparationStep::ADDITIONS, true)
                    || $step['action'] === 'ice' && isset($step['ingredient_id']);
                if ($transfer !== isset($step['source']) || $step['source'] === $step['target']) {
                    throw ValidationException::withMessages(["steps.$i.source" => __('Transfers and straining require distinct source and target vessels.')]);
                }
                if ($addition !== isset($step['ingredient_id']) || $addition !== isset($step['amount']) || $addition !== isset($step['units']) || !$addition && isset($step['amount_max'])) {
                    throw ValidationException::withMessages(["steps.$i.ingredient_id" => __('Only ingredient additions require an ingredient, its original amount and its unit.')]);
                }
                if (($step['action'] === 'finish') !== ($i === count($patch['steps']) - 1)) {
                    throw ValidationException::withMessages(["steps.$i.action" => __('Finish must be the final step.')]);
                }
                $expected = match ($step['action']) {
                    'measure' => 'jigger',
                    'shake', 'dryShake' => 'shaker',
                    'blend' => 'blender',
                    'express' => $step['target'] === 'mixing' ? 'mixing' : 'glass',
                    'rim', 'chill', 'garnish', 'finish' => 'glass',
                    default => null,
                };
                if ($expected !== null && $step['target'] !== $expected) {
                    throw ValidationException::withMessages(["steps.$i.target" => __('This action is incompatible with the target vessel.')]);
                }
                $previous = $patch['steps'][$i - 1] ?? null;
                if (($step['source'] === 'jigger') !== (($previous['action'] ?? null) === 'measure')
                    || $step['source'] === 'jigger' && ($step['action'] !== 'transfer' || $step['optional'] !== $previous['optional'])
                    || $step['target'] === 'jigger' && $step['action'] !== 'measure'
                ) {
                    throw ValidationException::withMessages(["steps.$i.source" => __('Measurement must be followed immediately by a jigger transfer with the same optional status.')]);
                }
            }
            unset($step);
        }

        return $patch;
    }

    /**
     * @param array<string, mixed> $patch
     */
    public static function apply(Cocktail|Ingredient $model, array $patch): void
    {
        if ($model instanceof Cocktail && isset($patch['steps']) && self::stepRows($model, $patch['steps']) === null) {
            throw ValidationException::withMessages(['steps' => __('Step ingredients, amounts, units and optional status must match the recipe in this bar. Edit the recipe first.')]);
        }
        $overrides = $model->knowledge_overrides ?? [];
        if (isset($patch['zh'])) {
            $patch['zh'] = array_replace($overrides['zh'] ?? [], $patch['zh']);
        }

        $model->knowledge_overrides = array_filter(array_replace($overrides, $patch), static fn ($value) => $value !== null) ?: null;
    }

    /**
     * Check occurrences, not just totals: the same ingredient can be added twice.
     *
     * @param list<array<string, mixed>> $steps
     * @return array<int, int>|null Step offset to recipe row offset, or null for an outdated plan.
     */
    public static function stepRows(Cocktail $cocktail, array $steps): ?array
    {
        $rows = [];
        $remaining = $cocktail->ingredients->all();
        foreach ($steps as $offset => $step) {
            if ($step['ingredient_id'] === null) {
                continue;
            }
            foreach ($remaining as $i => $line) {
                if ($step['ingredient_id'] === $line->ingredient_id
                    && (float) $step['amount'] === (float) $line->amount
                    && $step['units'] === $line->units
                    && ($step['amount_max'] === null) === ($line->amount_max === null)
                    && (float) $step['amount_max'] === (float) $line->amount_max
                    && $step['optional'] === (bool) $line->optional
                ) {
                    $rows[$offset] = $i;
                    unset($remaining[$i]);
                    continue 2;
                }
            }

            return null;
        }

        return $remaining ? null : $rows;
    }
}
