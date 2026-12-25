<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar\DTO;

use BarAssistant\Domain\Common\Price;

final readonly class PourCostCategoryItem
{
    public function __construct(
        public string $category,
        public float $pourCostPercent,
        public ?Price $revenue,
        public Price $cost,
    ) {
    }
}
