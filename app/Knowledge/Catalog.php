<?php

declare(strict_types=1);

namespace Kami\Cocktail\Knowledge;

use Illuminate\Container\Attributes\Scoped;

/**
 * Official text is separate from bar edits. Only import and maintenance jobs
 * need the large dictionaries. API requests read the stored projections.
 */
#[Scoped]
final class Catalog
{
    /** @var array<string, array<string, mixed>> */
    private array $files = [];

    /** @return array<string, mixed> */
    public function read(string $section): array
    {
        return $this->files[$section] ??= json_decode(
            file_get_contents(resource_path("data/knowledge/$section.json")),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    /** @return array<string, mixed>|null */
    public function gear(string $kind, string $name): ?array
    {
        return $this->read('gear')[$kind][$name] ?? null;
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>|null
     */
    public function translation(string $section, ?string $id, array $overrides): ?array
    {
        $entry = $id === null ? [] : $this->read($section)[$id] ?? [];
        foreach ($overrides['source_edits'] ?? [] as $field) {
            // A changed source text takes precedence over its old translation.
            $key = match ($field) {
                'color' => 'estimated_color',
                'strength' => 'strength_unverified',
                default => $field,
            };
            unset($entry[$key]);
        }

        return array_replace($entry, $overrides['zh'] ?? []) ?: null;
    }

    /** @return array<string, string> */
    public function techniqueNames(): array
    {
        return array_map(static fn (array $item): string => $item['name'], $this->read('techniques'));
    }
}
