<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use DateTimeImmutable;

final readonly class VarianceReport
{
    /**
     * @param VarianceReportItem[] $items
     */
    public function __construct(
        public CountingSessionId $sessionId,
        public array $items,
        public DateTimeImmutable $generatedAt,
    ) {
    }

    public function equals(self $other): bool
    {
        if (!$this->sessionId->equals($other->sessionId) || count($this->items) !== count($other->items)) {
            return false;
        }

        foreach ($this->items as $index => $item) {
            if (!isset($other->items[$index]) || !$item->equals($other->items[$index])) {
                return false;
            }
        }

        return $this->generatedAt == $other->generatedAt;
    }
}
