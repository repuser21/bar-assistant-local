<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Presenters;

use DateTimeImmutable;
use BarAssistant\Domain\Bar\WasteLog;
use BarAssistant\Domain\Common\Price;
use BarAssistant\Domain\Bar\VarianceReport;
use BarAssistant\Domain\Bar\CountingSession;
use BarAssistant\Application\Bar\DTO\COGSReport;
use BarAssistant\Domain\Bar\IngredientInventoryItem;
use BarAssistant\Application\Bar\DTO\PourCostAnalytics;
use BarAssistant\Application\Bar\DTO\SittingValueReport;

final class InventoryPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function inventoryItem(IngredientInventoryItem $item): array
    {
        return [
            'ingredient_id' => $item->ingredientId->value,
            'stock_level' => $item->stockLevel?->toArray(),
            'par_level' => $item->parLevel === null ? null : [
                'reorder_point' => $item->parLevel->reorderPoint,
                'target_level' => $item->parLevel->targetLevel,
                'units' => $item->parLevel->units->value,
            ],
            'is_low' => $item->isLow(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function session(CountingSession $session): array
    {
        $items = [];
        foreach ($session->getItems() as $item) {
            $items[] = [
                'ingredient_id' => $item->ingredientId->value,
                'opening' => $item->openingLevel->toArray(),
                'closing' => $item->closingLevel?->toArray(),
            ];
        }

        return [
            'id' => $session->getId()?->value,
            'bar_id' => $session->getBarId()->value,
            'name' => $session->getName(),
            'status' => $session->getStatus()->value,
            'started_at' => self::date($session->getStartedAt()),
            'closed_at' => $session->getClosedAt() === null ? null : self::date($session->getClosedAt()),
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function varianceReport(VarianceReport $report): array
    {
        $items = [];
        foreach ($report->items as $item) {
            $items[] = [
                'ingredient_id' => $item->ingredientId->value,
                'opening' => $item->opening->toArray(),
                'closing' => $item->closing->toArray(),
                'usage' => $item->usage,
                'expected_usage' => $item->expectedUsage,
                'variance_percent' => $item->variancePercent,
            ];
        }

        return [
            'session_id' => $report->sessionId->value,
            'items' => $items,
            'generated_at' => self::date($report->generatedAt),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function cogs(COGSReport $report): array
    {
        $items = [];
        foreach ($report->items as $item) {
            $items[] = [
                'ingredient_id' => $item->ingredientId->value,
                'category' => $item->category,
                'usage_quantity' => $item->usageQuantity,
                'units' => $item->units->value,
                'unit_cost' => self::price($item->unitCost),
                'total_cost' => self::price($item->totalCost),
                'priced' => $item->priced,
            ];
        }

        return [
            'session_id' => $report->sessionId->value,
            'total_cogs' => self::price($report->totalCOGS),
            'items' => $items,
            'generated_at' => self::date($report->generatedAt),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function sittingValue(SittingValueReport $report): array
    {
        $items = [];
        foreach ($report->items as $item) {
            $items[] = [
                'ingredient_id' => $item->ingredientId->value,
                'stock_level' => $item->stockLevel->toArray(),
                'unit_price' => self::price($item->unitPrice),
                'line_value' => self::price($item->lineValue),
                'priced' => $item->priced,
            ];
        }

        return [
            'bar_id' => $report->barId->value,
            'total_value' => self::price($report->totalValue),
            'total_bottles' => $report->totalBottles,
            'total_items' => $report->totalItems,
            'items' => $items,
            'generated_at' => self::date($report->generatedAt),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function pourCostAnalytics(PourCostAnalytics $analytics): array
    {
        $categories = [];
        foreach ($analytics->categories as $category) {
            $categories[] = [
                'category' => $category->category,
                'pour_cost_percent' => $category->pourCostPercent,
                'revenue' => $category->revenue === null ? null : self::price($category->revenue),
                'cost' => self::price($category->cost),
            ];
        }

        return [
            'bar_id' => $analytics->barId->value,
            'blended_pour_cost_percent' => $analytics->blendedPourCostPercent,
            'categories' => $categories,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function wasteLog(WasteLog $wasteLog): array
    {
        return [
            'id' => $wasteLog->getId()?->value,
            'bar_id' => $wasteLog->getBarId()->value,
            'ingredient_id' => $wasteLog->getIngredientId()->value,
            'quantity' => $wasteLog->getAmount()->quantity,
            'units' => $wasteLog->getAmount()->units->value,
            'bottle_count' => $wasteLog->getAmount()->bottleCount,
            'reason' => $wasteLog->getReason(),
            'category' => $wasteLog->getCategory()->value,
            'notes' => $wasteLog->getNotes(),
            'created_at' => self::date($wasteLog->getCreatedAt()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function price(Price $price): array
    {
        return [
            'amount' => $price->getAsFloat(),
            'amount_minor' => $price->getAsMinor(),
            'currency' => $price->getCurrency(),
            'formatted' => $price->getFormatted(),
        ];
    }

    private static function date(DateTimeImmutable $date): string
    {
        return $date->format(DATE_ATOM);
    }
}
