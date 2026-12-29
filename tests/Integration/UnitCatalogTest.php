<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\TestCase;
use Symfony\Component\Process\Process;

final class UnitCatalogTest extends TestCase
{
    public function test_frontend_conversion_snapshot_matches_domain_unit_rules(): void
    {
        $process = new Process([PHP_BINARY, base_path('scripts/export-units.php')]);
        $process->mustRun();
        $this->assertJsonStringEqualsJsonFile(resource_path('data/knowledge/units.json'), $process->getOutput());
        $units = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(30, $units['oz']);
        $this->assertSame(0.3125, $units['dashes']);
        $this->assertSame(5, $units['teaspoon']);
        $this->assertSame(60, $units['topup']);
        $this->assertArrayNotHasKey('sprigs', $units);
        $this->assertArrayNotHasKey('drops', $units);
    }
}
