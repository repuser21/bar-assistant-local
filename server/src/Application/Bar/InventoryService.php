<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar;

use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\ParLevel;
use BarAssistant\Domain\Bar\PourCost;
use BarAssistant\Domain\Bar\StockLevel;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Bar\BarInventoryRepository;
use BarAssistant\Domain\Bar\IngredientInventoryItem;
use BarAssistant\Domain\Bar\IngredientInventoryStatus;
use BarAssistant\Domain\Ingredient\IngredientPriceRepository;
use BarAssistant\Application\Exception\EntityNotFoundException;
use BarAssistant\Application\Bar\DTO\BarInventoryStockChangeRequest;

final readonly class InventoryService
{
    public function __construct(
        private BarInventoryRepository $barInventoryRepository,
        private IngredientPriceRepository $ingredientPriceRepository,
    ) {
    }

    /**
     * Put multiple ingredients in stock for a bar
     */
    public function putMultipleIngredientsInStock(BarInventoryStockChangeRequest $request): void
    {
        $barInventory = $this->barInventoryRepository->findByBarId(new BarId($request->barId));
        if ($barInventory === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        $quantitiesByIngredient = [];
        foreach ($request->quantities ?? [] as $quantity) {
            $quantitiesByIngredient[$quantity['ingredient_id']] = $quantity;
        }

        foreach ($request->ingredientIds as $ingredientId) {
            if (isset($quantitiesByIngredient[$ingredientId])) {
                continue;
            }

            // Storing an ingredient without quantities keeps the levels it already has
            $existing = $barInventory->findIngredient(new IngredientId($ingredientId));
            $barInventory->putIngredient(
                ingredientId: new IngredientId($ingredientId),
                status: IngredientInventoryStatus::InStock,
                stockLevel: $existing?->stockLevel,
                parLevel: $existing?->parLevel,
            );
        }

        foreach ($quantitiesByIngredient as $ingredientId => $quantity) {
            $units = Unit::from($quantity['units']);
            $reorderPoint = $quantity['reorder_point'] ?? null;
            $targetLevel = $quantity['target_level'] ?? null;

            $barInventory->putIngredient(
                ingredientId: new IngredientId($ingredientId),
                status: IngredientInventoryStatus::InStock,
                stockLevel: StockLevel::create(
                    quantity: (float) $quantity['quantity'],
                    units: $units,
                    bottleCount: $quantity['bottle_count'] ?? null,
                ),
                parLevel: $reorderPoint !== null && $targetLevel !== null
                    ? ParLevel::create(reorderPoint: (float) $reorderPoint, targetLevel: (float) $targetLevel, units: $units)
                    : null,
            );
        }

        $this->barInventoryRepository->save($barInventory);
    }

    public function removeMultipleIngredientsFromStock(BarInventoryStockChangeRequest $request): void
    {
        $barInventory = $this->barInventoryRepository->findByBarId(new BarId($request->barId));
        if ($barInventory === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        foreach ($request->ingredientIds as $ingredientId) {
            $barInventory->removeIngredient(new IngredientId($ingredientId));
        }

        $this->barInventoryRepository->save($barInventory);
    }

    /**
     * @return IngredientInventoryItem[]
     */
    public function getLowStockIngredients(BarId $barId): array
    {
        $barInventory = $this->barInventoryRepository->findByBarId($barId);
        if ($barInventory === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        return $barInventory->getLowStockIngredients();
    }

    /**
     * @return IngredientInventoryItem[]
     */
    public function getStockedIngredients(BarId $barId): array
    {
        $barInventory = $this->barInventoryRepository->findByBarId($barId);
        if ($barInventory === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        return $barInventory->getInStockIngredients();
    }

    public function calculatePourCost(IngredientId $ingredientId, BarId $barId, AmountWithUnits $pourAmount): ?PourCost
    {
        $prices = $this->ingredientPriceRepository->findByIngredientIds(barId: $barId, ingredientIds: [$ingredientId]);
        $price = $prices[$ingredientId->value] ?? null;
        if ($price === null) {
            return null;
        }

        return PourCost::calculate(
            ingredientPrice: $price->getPrice(),
            priceAmount: $price->getAmountWithUnits(),
            pourAmount: $pourAmount,
        );
    }
}
