<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Exception\DomainException;

final readonly class ParLevel
{
    private function __construct(
        public float $reorderPoint,
        public float $targetLevel,
        public Unit $units,
    ) {
        if ($reorderPoint < 0) {
            throw new DomainException('Reorder point must be greater than or equal to 0.');
        }

        if ($targetLevel < $reorderPoint) {
            throw new DomainException('Target level must be greater than or equal to the reorder point.');
        }

        if (!$units->isConvertable()) {
            throw new DomainException('Par level units must be one of: ' . implode(', ', Unit::CONVERTABLE_UNITS) . '.');
        }
    }

    public static function create(float $reorderPoint, float $targetLevel, Unit $units): self
    {
        return new self($reorderPoint, $targetLevel, $units);
    }

    public function isBelow(StockLevel $current): bool
    {
        $quantity = $current->quantityIn(units: $this->units);

        if ($quantity === null) {
            return false;
        }

        return $quantity < $this->reorderPoint;
    }

    public function equals(self $other): bool
    {
        return $this->reorderPoint === $other->reorderPoint
            && $this->targetLevel === $other->targetLevel
            && $this->units->value === $other->units->value;
    }
}
