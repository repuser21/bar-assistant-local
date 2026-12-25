<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar\DTO;

use BarAssistant\Domain\Common\Price;
use BarAssistant\Domain\Bar\StockLevel;
use BarAssistant\Domain\Ingredient\IngredientId;

final readonly class SittingValueItem
{
    public function __construct(
        public IngredientId $ingredientId,
        public StockLevel $stockLevel,
        public Price $unitPrice,
        public Price $lineValue,
        public bool $priced,
    ) {
    }
}
