<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar\DTO;

use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Price;
use BarAssistant\Domain\Ingredient\IngredientId;

final readonly class COGSReportItem
{
    public function __construct(
        public IngredientId $ingredientId,
        public float $usageQuantity,
        public Unit $units,
        public Price $unitCost,
        public Price $totalCost,
        public ?string $category,
        public bool $priced,
    ) {
    }
}
