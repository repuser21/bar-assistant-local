<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar\DTO;

use BarAssistant\Domain\Bar\BarId;

final readonly class PourCostAnalytics
{
    /**
     * @param PourCostCategoryItem[] $categories
     */
    public function __construct(
        public BarId $barId,
        public float $blendedPourCostPercent,
        public array $categories,
    ) {
    }
}
