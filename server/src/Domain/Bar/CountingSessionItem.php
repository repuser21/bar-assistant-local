<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use BarAssistant\Domain\Ingredient\IngredientId;

final readonly class CountingSessionItem
{
    public function __construct(
        public IngredientId $ingredientId,
        public StockLevel $openingLevel,
        public ?StockLevel $closingLevel = null,
    ) {
    }

    public function equals(self $other): bool
    {
        if (!$this->ingredientId->equals($other->ingredientId) || !$this->openingLevel->equals($other->openingLevel)) {
            return false;
        }

        if ($this->closingLevel === null || $other->closingLevel === null) {
            return $this->closingLevel === $other->closingLevel;
        }

        return $this->closingLevel->equals($other->closingLevel);
    }
}
