<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar\DTO;

readonly class LogWasteRequest
{
    public function __construct(
        public int $barId,
        public int $ingredientId,
        public float $quantity,
        public string $units,
        public ?int $bottleCount,
        public string $reason,
        public string $category,
        public ?string $notes = null,
    ) {
    }
}
