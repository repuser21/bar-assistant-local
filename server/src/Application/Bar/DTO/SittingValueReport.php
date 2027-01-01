<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar\DTO;

use DateTimeImmutable;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\Price;

final readonly class SittingValueReport
{
    /**
     * @param SittingValueItem[] $items
     */
    public function __construct(
        public BarId $barId,
        public Price $totalValue,
        public int $totalBottles,
        public int $totalItems,
        public array $items,
        public DateTimeImmutable $generatedAt,
    ) {
    }
}
