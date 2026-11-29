<?php

declare(strict_types=1);

namespace Kami\Cocktail\GenAI;

use InvalidArgumentException;

final readonly class ImageStyle
{
    /**
     * @param list<string> $prompts
     */
    public function __construct(
        public string $identifier,
        public array $prompts,
    ) {
        if (trim($identifier) === '') {
            throw new InvalidArgumentException('Image style identifier cannot be empty.');
        }

        if ($prompts === []) {
            throw new InvalidArgumentException('Image style must define at least one prompt.');
        }

        foreach ($prompts as $prompt) {
            if (trim($prompt) === '') {
                throw new InvalidArgumentException('Image style prompts cannot be empty.');
            }
        }
    }

    public function randomPrompt(): string
    {
        return $this->prompts[array_rand($this->prompts)];
    }
}
