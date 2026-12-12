<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Brick\Money\Money;
use Brick\Math\RoundingMode;
use Brick\Money\Context\DefaultContext;

readonly class CocktailPrice
{
    public function __construct(
        public PriceCategory $priceCategory,
        public Cocktail $cocktail,
    ) {
    }

    public function getTotalPrice(): Money
    {
        $totalPrice = Money::of(0, $this->priceCategory->getCurrency())->toRational();

        /** @var CocktailIngredient */
        foreach ($this->cocktail->ingredients as $cocktailIngredient) {
            $pricePerPour = $cocktailIngredient->getConvertedPricePerUse($this->priceCategory);

            if ($pricePerPour === null) {
                continue;
            }

            $totalPrice = $totalPrice->plus($pricePerPour);
        }

        return $totalPrice->toContext(new DefaultContext(), RoundingMode::Down);
    }
}
