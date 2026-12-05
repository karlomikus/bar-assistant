<?php

declare(strict_types=1);

namespace Kami\Cocktail\GenAI;

/**
 * Maps AI features to the providers that support them, as documented by the
 * Laravel AI SDK. Provider names must match the keys of the `ai.providers`
 * config.
 */
final class AiProviders
{
    public const string FEATURE_TEXT = 'text';

    public const string FEATURE_IMAGES = 'images';

    public const string FEATURE_CLASSIFICATION = 'classification';

    /**
     * @var array<string, array<int, string>>
     */
    private const array FEATURE_PROVIDERS = [
        self::FEATURE_TEXT => [
            'openai',
            'openai-compatible',
            'anthropic',
            'gemini',
            'azure',
            'bedrock',
            'groq',
            'xai',
            'deepseek',
            'mistral',
            'ollama',
            'openrouter',
            'cohere',
        ],
        self::FEATURE_IMAGES => ['openai', 'gemini', 'xai', 'azure', 'bedrock', 'openrouter'],
        self::FEATURE_CLASSIFICATION => ['openai', 'openai-compatible', 'gemini', 'typesafe', 'openrouter'],
    ];

    /**
     * @return array<int, string> provider names that support the feature
     */
    public static function supported(string $feature): array
    {
        return self::FEATURE_PROVIDERS[$feature] ?? [];
    }

    public static function supports(string $feature, string $provider): bool
    {
        return in_array($provider, self::supported($feature), true);
    }

    /**
     * Provider used for text generation, null when not configured.
     */
    public static function text(): ?string
    {
        $provider = config('bar-assistant.ai.provider');

        return is_string($provider) && $provider !== '' ? $provider : null;
    }

    /**
     * Provider used for image generation, null when not configured.
     */
    public static function images(): ?string
    {
        $provider = config('bar-assistant.ai.provider_image');

        return is_string($provider) && $provider !== '' ? $provider : null;
    }

    /**
     * Model used for classification, null when not configured.
     */
    public static function classificationModel(): ?string
    {
        $model = config('bar-assistant.ai.model_classification');

        return is_string($model) && $model !== '' ? $model : null;
    }

    /**
     * Provider used for classification. Falls back to the text provider when it
     * supports classification, null when no classification-capable provider is
     * configured.
     */
    public static function classification(): ?string
    {
        $provider = config('bar-assistant.ai.provider_classification');
        if (is_string($provider) && $provider !== '') {
            return self::supports(self::FEATURE_CLASSIFICATION, $provider) ? $provider : null;
        }

        $textProvider = self::text();

        return $textProvider !== null && self::supports(self::FEATURE_CLASSIFICATION, $textProvider)
            ? $textProvider
            : null;
    }

    /**
     * Whether the feature has a configured and supported provider.
     */
    public static function isEnabled(string $feature): bool
    {
        return match ($feature) {
            self::FEATURE_TEXT => ($provider = self::text()) !== null && self::supports($feature, $provider),
            self::FEATURE_IMAGES => ($provider = self::images()) !== null && self::supports($feature, $provider),
            self::FEATURE_CLASSIFICATION => self::classification() !== null,
            default => false,
        };
    }

    /**
     * Shared request timeout (in seconds) applied to all AI operations.
     */
    public static function timeout(): int
    {
        $timeout = config('bar-assistant.ai.timeout', 180);

        return is_numeric($timeout) ? (int) $timeout : 180;
    }
}
