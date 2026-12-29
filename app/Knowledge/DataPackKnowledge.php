<?php

declare(strict_types=1);

namespace Kami\Cocktail\Knowledge;

use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Validation\ValidationException;
use Kami\Cocktail\External\Import\DataPackMediaMode;

/** Only provenance and hand edits travel in a data pack; derived fields are rebuilt. */
final class DataPackKnowledge
{
    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    public static function export(Cocktail|Ingredient $model, array $record): array
    {
        if ($model->catalog_id !== null) {
            $record['catalog_id'] = $model->catalog_id;
        }
        $edits = $model->knowledge_overrides;
        if ($edits === null) {
            return $record;
        }

        if ($model instanceof Cocktail && isset($edits['steps'])) {
            $rows = KnowledgeEdits::stepRows($model, $edits['steps']);
            $indices = $model->ingredients->pluck('ingredient_id')->flip();
            foreach ($edits['steps'] as $i => &$step) {
                $id = $step['ingredient_id'];
                unset($step['ingredient_id']);
                if ($id === null) {
                    continue;
                }
                if (!$indices->has($id)) {
                    // A stale draft referencing removed ingredients has no portable recipe-local ID.
                    unset($edits['steps']);
                    break;
                }
                $source = $record['ingredients'][$rows[$i] ?? $indices[$id]];
                $step['ingredient_ref'] = $source['_id'];
                if ($rows !== null) {
                    foreach (['amount', 'amount_max', 'units'] as $field) {
                        $step[$field] = $source[$field];
                    }
                }
            }
            unset($step);
        }
        if ($edits) {
            $record['knowledge_overrides'] = $edits;
        }

        return $record;
    }

    /**
     * @param array<string, mixed> $record
     * @param array<string, int> $ingredientRefs
     * @return array{catalog_id:?string, knowledge_overrides:?string}
     */
    public static function import(array $record, DataPackMediaMode $mode, bool $cocktail, array $ingredientRefs = []): array
    {
        $starter = $mode === DataPackMediaMode::StarterCatalog;
        $id = $starter ? $record['_id'] : ($record['catalog_id'] ?? null);
        if ($id !== null && (!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{1,160}$/D', $id))) {
            throw ValidationException::withMessages(['catalog_id' => '无效的知识库标识。']);
        }

        $edits = $starter ? null : $record['knowledge_overrides'] ?? null;
        if ($edits !== null) {
            if (!is_array($edits)) {
                throw ValidationException::withMessages(['knowledge_overrides' => '无效的知识库修订。']);
            }
            if (is_array($edits['steps'] ?? null)) {
                foreach ($edits['steps'] as &$step) {
                    $ref = $step['ingredient_ref'] ?? null;
                    if (!is_array($step) || ($ref !== null && (!is_string($ref) || !isset($ingredientRefs[$ref])))) {
                        throw ValidationException::withMessages(['steps' => '数据包中的步骤引用了当前配方以外的原料。']);
                    }
                    unset($step['ingredient_ref']);
                    $step['ingredient_id'] = $ingredientRefs[$ref] ?? null;
                }
                unset($step);
            }
            $edits = KnowledgeEdits::validate($edits, $cocktail, dataPack: true);
        }

        return [
            'catalog_id' => $id,
            'knowledge_overrides' => $edits !== null ? json_encode($edits, JSON_THROW_ON_ERROR) : null,
        ];
    }
}
