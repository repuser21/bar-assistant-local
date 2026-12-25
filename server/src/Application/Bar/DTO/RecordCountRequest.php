<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar\DTO;

readonly class RecordCountRequest
{
    public function __construct(
        public int $barId,
        public int $sessionId,
        public int $ingredientId,
        public float $quantity,
        public string $units,
        public ?int $bottleCount = null,
    ) {
    }
}
