<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Exception\DomainException;

final readonly class VarianceReportItem
{
    private function __construct(
        public IngredientId $ingredientId,
        public StockLevel $opening,
        public StockLevel $closing,
        public float $usage,
        public ?float $expectedUsage = null,
        public ?float $variancePercent = null,
    ) {
    }

    /**
     * Usage is expressed in the units of the opening level.
     */
    public static function fromLevels(IngredientId $ingredientId, StockLevel $opening, StockLevel $closing): self
    {
        $closingQuantity = $closing->quantityIn(units: $opening->units);
        if ($closingQuantity === null) {
            throw new DomainException('Opening and closing levels use units that cannot be converted to each other.');
        }

        return new self(
            ingredientId: $ingredientId,
            opening: $opening,
            closing: $closing,
            usage: round($opening->quantity - $closingQuantity, 4),
        );
    }

    public function equals(self $other): bool
    {
        return $this->ingredientId->equals($other->ingredientId)
            && $this->opening->equals($other->opening)
            && $this->closing->equals($other->closing)
            && $this->usage === $other->usage
            && $this->expectedUsage === $other->expectedUsage
            && $this->variancePercent === $other->variancePercent;
    }
}
