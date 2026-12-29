<?php

declare(strict_types=1);

use Kami\RecipeUtils\DefaultUnits;
use BarAssistant\Domain\Common\Unit;
use Kami\RecipeUtils\UnitConverter\Units;
use BarAssistant\Domain\Common\AmountWithUnits;

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Preserve the domain's distinction between parser aliases and quantities
// recognised by CocktailCalculator after import. Unknown units have no ml value.
$names = array_merge(array_column(Units::cases(), 'value'), ...array_values(DefaultUnits::get()));
$volumes = [];
$ml = Unit::from('ml');
foreach (array_unique($names) as $name) {
    $unit = Unit::from($name);
    if ($unit->isTopup()) {
        $volumes[$unit->value] = Unit::TOPUP_VOLUME_ML;
    } elseif ($unit->getAsEnum() !== null) {
        $volumes[$unit->value] = AmountWithUnits::from(1, $unit)->convertTo($ml)->amountMin;
    }
}
ksort($volumes);
echo json_encode($volumes, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
