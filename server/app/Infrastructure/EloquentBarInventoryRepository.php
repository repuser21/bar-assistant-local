<?php

declare(strict_types=1);

namespace Kami\Cocktail\Infrastructure;

use RuntimeException;
use BarAssistant\Domain\Bar\BarId;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\ParLevel;
use BarAssistant\Domain\Bar\StockLevel;
use Kami\Cocktail\Models\BarIngredient;
use BarAssistant\Domain\Bar\BarInventory;
use Kami\Cocktail\Models\Bar as ModelBar;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Bar\BarInventoryRepository;
use BarAssistant\Domain\Bar\IngredientInventoryItem;
use BarAssistant\Domain\Bar\IngredientInventoryStatus;

final class EloquentBarInventoryRepository implements BarInventoryRepository
{
    public function findByBarId(BarId $barId): ?BarInventory
    {
        $model = ModelBar::find($barId->value);
        if ($model === null) {
            return null;
        }

        return self::map(barId: $barId, rows: self::loadRows($barId));
    }

    public function save(BarInventory $barInventory): BarInventory
    {
        $model = ModelBar::find($barInventory->getBarId()->value);
        if ($model === null) {
            throw new RuntimeException('Cannot save inventory for non-existent bar.');
        }

        $inStockItems = $barInventory->getInStockIngredients();
        $inStockIngredientIds = array_map(
            static fn (IngredientInventoryItem $item): int => $item->ingredientId->value,
            $inStockItems,
        );

        if ($inStockIngredientIds === []) {
            $model->shelfIngredients()->delete();

            return BarInventory::create($barInventory->getBarId());
        }

        $model->shelfIngredients()
            ->whereNotIn('ingredient_id', $inStockIngredientIds)
            ->delete();

        $existingRows = $model->shelfIngredients()->get()->keyBy('ingredient_id');

        foreach ($inStockItems as $item) {
            $row = $existingRows->get($item->ingredientId->value);
            if (!$row instanceof BarIngredient) {
                $row = new BarIngredient();
                $row->bar_id = $model->id;
                $row->ingredient_id = $item->ingredientId->value;
            }

            self::fillQuantityColumns(row: $row, item: $item);
            $row->save();
        }

        return self::map(barId: $barInventory->getBarId(), rows: self::loadRows($barInventory->getBarId()));
    }

    private static function fillQuantityColumns(BarIngredient $row, IngredientInventoryItem $item): void
    {
        $stockLevel = $item->stockLevel;
        $parLevel = $item->parLevel;

        $row->quantity = $stockLevel?->quantity;
        $row->bottle_count = $stockLevel?->bottleCount;
        $row->quantity_units = $stockLevel?->units->value ?? $parLevel?->units->value;
        $row->reorder_point = null;
        $row->target_level = null;

        if ($parLevel === null) {
            return;
        }

        // Only one units column is stored, so the par level is persisted in the stock level units
        $storageUnits = $stockLevel?->units ?? $parLevel->units;
        $reorderPoint = $parLevel->reorderPoint;
        $targetLevel = $parLevel->targetLevel;
        if ($storageUnits->value !== $parLevel->units->value && $storageUnits->isConvertable()) {
            $reorderPoint = AmountWithUnits::from(amountMin: $reorderPoint, units: $parLevel->units)->convertTo(toUnits: $storageUnits)->amountMin;
            $targetLevel = AmountWithUnits::from(amountMin: $targetLevel, units: $parLevel->units)->convertTo(toUnits: $storageUnits)->amountMin;
        }

        $row->reorder_point = $reorderPoint;
        $row->target_level = $targetLevel;
    }

    /**
     * @return Collection<int, BarIngredient>
     */
    private static function loadRows(BarId $barId): Collection
    {
        return BarIngredient::query()
            ->where('bar_id', $barId->value)
            ->get();
    }

    private static function mapStockLevel(BarIngredient $row): ?StockLevel
    {
        if ($row->quantity === null || $row->quantity_units === null) {
            return null;
        }

        return StockLevel::create(
            quantity: (float) $row->quantity,
            units: Unit::from((string) $row->quantity_units),
            bottleCount: $row->bottle_count === null ? null : (int) $row->bottle_count,
        );
    }

    private static function mapParLevel(BarIngredient $row): ?ParLevel
    {
        if ($row->reorder_point === null || $row->target_level === null || $row->quantity_units === null) {
            return null;
        }

        $units = Unit::from((string) $row->quantity_units);
        if (!$units->isConvertable()) {
            return null;
        }

        return ParLevel::create(
            reorderPoint: (float) $row->reorder_point,
            targetLevel: (float) $row->target_level,
            units: $units,
        );
    }

    /**
     * @param Collection<int, BarIngredient> $rows
     */
    private static function map(BarId $barId, Collection $rows): BarInventory
    {
        $barInventory = BarInventory::create($barId);

        $inStockIngredientIds = [];
        foreach ($rows as $row) {
            $inStockIngredientIds[] = (int) $row->ingredient_id;
            $barInventory->putIngredient(
                ingredientId: new IngredientId((int) $row->ingredient_id),
                status: IngredientInventoryStatus::InStock,
                stockLevel: self::mapStockLevel($row),
                parLevel: self::mapParLevel($row),
            );
        }

        if ($inStockIngredientIds === []) {
            return $barInventory;
        }

        $placeholders = implode(',', array_fill(0, count($inStockIngredientIds), '?'));
        $complexIngredients = DB::table('complex_ingredients')
            ->select('main_ingredient_id as ingredient_id')
            ->join('ingredients', 'ingredients.id', 'complex_ingredients.main_ingredient_id')
            ->where('ingredients.bar_id', $barId->value)
            ->groupBy('main_ingredient_id')
            ->havingRaw('MIN((ingredient_id IN ('.$placeholders.'))::int) = 1', $inStockIngredientIds)
            ->get();

        foreach ($complexIngredients as $complexIngredient) {
            if (!is_int($complexIngredient->ingredient_id) && !(is_string($complexIngredient->ingredient_id) && is_numeric($complexIngredient->ingredient_id))) {
                continue;
            }

            $complexIngredientId = (int) $complexIngredient->ingredient_id;
            if (in_array($complexIngredientId, $inStockIngredientIds, true)) {
                continue;
            }

            $barInventory->putIngredient(new IngredientId($complexIngredientId), IngredientInventoryStatus::Makeable);
        }

        return $barInventory;
    }
}
