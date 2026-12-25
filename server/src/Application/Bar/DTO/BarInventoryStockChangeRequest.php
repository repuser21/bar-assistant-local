<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar\DTO;

readonly class BarInventoryStockChangeRequest
{
    /**
     * @param int[] $ingredientIds
     * @param array<int, array{ingredient_id: int, quantity: float, units: string, bottle_count?: ?int, reorder_point?: ?float, target_level?: ?float}>|null $quantities
     */
    public function __construct(
        public int $barId,
        public array $ingredientIds,
        public ?array $quantities = null,
    ) {
    }
}
