<?php

declare(strict_types=1);

namespace Kami\Cocktail\GenAI\Concerns;

use Kami\Cocktail\GenAI\AiProviders;

trait UsesConfiguredModel
{
    public function model(): ?string
    {
        $model = config('bar-assistant.ai.model');

        return is_string($model) && $model !== '' ? $model : null;
    }

    /**
     * Picked up automatically by the Laravel AI SDK's Promptable::getTimeout().
     */
    public function timeout(): int
    {
        return AiProviders::timeout();
    }
}
