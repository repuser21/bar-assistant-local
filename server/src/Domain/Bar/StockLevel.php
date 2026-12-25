<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Exception\DomainException;

final readonly class StockLevel
{
    private function __construct(
        public float $quantity,
        public Unit $units,
        public ?int $bottleCount = null,
    ) {
        if ($quantity < 0) {
            throw new DomainException('Stock quantity must be greater than or equal to 0.');
        }

        if ($bottleCount !== null && $bottleCount < 0) {
            throw new DomainException('Bottle count must be greater than or equal to 0.');
        }

        if ($units->value === '') {
            throw new DomainException('Stock units must not be empty.');
        }
    }

    public static function create(float $quantity, Unit $units, ?int $bottleCount = null): self
    {
        return new self($quantity, $units, $bottleCount);
    }

    /**
     * Quantity expressed in the given units, or null when the two units cannot be compared.
     */
    public function quantityIn(Unit $units): ?float
    {
        if ($this->units->value === $units->value) {
            return $this->quantity;
        }

        if (!$this->units->isConvertable() || !$units->isConvertable()) {
            return null;
        }

        return AmountWithUnits::from(amountMin: $this->quantity, units: $this->units)
            ->convertTo(toUnits: $units)
            ->amountMin;
    }

    public function equals(self $other): bool
    {
        return $this->quantity === $other->quantity
            && $this->units->value === $other->units->value
            && $this->bottleCount === $other->bottleCount;
    }

    /**
     * @return array{quantity: float, units: string, bottle_count: ?int}
     */
    public function toArray(): array
    {
        return [
            'quantity' => $this->quantity,
            'units' => $this->units->value,
            'bottle_count' => $this->bottleCount,
        ];
    }
}
