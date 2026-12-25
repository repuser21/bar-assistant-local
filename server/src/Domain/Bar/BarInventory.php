<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Exception\DomainException;

final class BarInventory
{
    /**
     * @param IngredientInventoryItem[] $ingredients
     */
    private function __construct(
        private BarId $barId,
        private array $ingredients = [],
    ) {
    }

    /**
     * @param IngredientInventoryItem[] $ingredients
     */
    public static function create(BarId $barId, array $ingredients = []): self
    {
        return new self(
            barId: $barId,
            ingredients: $ingredients,
        );
    }

    public function getBarId(): BarId
    {
        return $this->barId;
    }

    /**
     * @return IngredientInventoryItem[]
     */
    public function getIngredients(): array
    {
        return $this->ingredients;
    }

    public function putIngredient(
        IngredientId $ingredientId,
        IngredientInventoryStatus $status,
        ?StockLevel $stockLevel = null,
        ?ParLevel $parLevel = null,
    ): self {
        $this->removeIngredient($ingredientId);

        $this->ingredients[] = new IngredientInventoryItem(
            ingredientId: $ingredientId,
            ingredientStatus: $status,
            stockLevel: $stockLevel,
            parLevel: $parLevel,
        );

        return $this;
    }

    public function removeIngredient(IngredientId $ingredientId): self
    {
        $this->ingredients = array_values(array_filter(
            $this->ingredients,
            static fn (IngredientInventoryItem $inventoryIngredient): bool => !$inventoryIngredient->ingredientId->equals($ingredientId)
        ));

        return $this;
    }

    /**
     * @return IngredientInventoryItem[]
     */
    public function getVariantIngredients(): array
    {
        return array_values(array_filter(
            $this->ingredients,
            static fn (IngredientInventoryItem $item): bool => $item->isInStockAsVariant()
        ));
    }

    /**
     * @return IngredientInventoryItem[]
     */
    public function getInStockIngredients(): array
    {
        return array_values(array_filter(
            $this->ingredients,
            static fn (IngredientInventoryItem $item): bool => $item->isInStock()
        ));
    }

    /**
     * @return IngredientInventoryItem[]
     */
    public function getLowStockIngredients(): array
    {
        return array_values(array_filter(
            $this->ingredients,
            static fn (IngredientInventoryItem $item): bool => $item->isLow()
        ));
    }

    public function findIngredient(IngredientId $ingredientId): ?IngredientInventoryItem
    {
        foreach ($this->ingredients as $item) {
            if ($item->ingredientId->equals($ingredientId)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Deducts a quantity from the stocked level of an ingredient. The resulting level never goes below zero.
     */
    public function deductStock(IngredientId $ingredientId, StockLevel $amount): self
    {
        $item = $this->findIngredient($ingredientId);
        if ($item === null || !$item->isInStock() || $item->stockLevel === null) {
            return $this;
        }

        $deduction = $amount->quantityIn(units: $item->stockLevel->units);
        if ($deduction === null) {
            throw new DomainException('The deducted amount uses units that cannot be converted to the stocked units.');
        }

        $bottleCount = $item->stockLevel->bottleCount;
        if ($bottleCount !== null && $amount->bottleCount !== null) {
            $bottleCount = max(0, $bottleCount - $amount->bottleCount);
        }

        return $this->putIngredient(
            ingredientId: $ingredientId,
            status: $item->ingredientStatus,
            stockLevel: StockLevel::create(
                quantity: max(0.0, round($item->stockLevel->quantity - $deduction, 4)),
                units: $item->stockLevel->units,
                bottleCount: $bottleCount,
            ),
            parLevel: $item->parLevel,
        );
    }
}
