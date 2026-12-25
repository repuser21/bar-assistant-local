<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar;

use DateTimeImmutable;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\WasteLog;
use BarAssistant\Domain\Bar\StockLevel;
use BarAssistant\Domain\Bar\WasteLogRepository;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Bar\BarInventoryRepository;
use BarAssistant\Application\Bar\DTO\LogWasteRequest;
use BarAssistant\Application\Exception\EntityNotFoundException;

final readonly class WasteLogService
{
    public function __construct(
        private BarInventoryRepository $barInventoryRepository,
        private WasteLogRepository $wasteLogRepository,
    ) {
    }

    public function logWaste(LogWasteRequest $request): WasteLog
    {
        $barId = new BarId($request->barId);
        $barInventory = $this->barInventoryRepository->findByBarId($barId);
        if ($barInventory === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        $amount = StockLevel::create(
            quantity: $request->quantity,
            units: Unit::from($request->units),
            bottleCount: $request->bottleCount,
        );

        $wasteLog = WasteLog::create(
            barId: $barId,
            ingredientId: new IngredientId($request->ingredientId),
            amount: $amount,
            reason: $request->reason,
            category: $request->category,
            notes: $request->notes,
        );

        $barInventory->deductStock(ingredientId: $wasteLog->getIngredientId(), amount: $amount);

        $this->barInventoryRepository->save($barInventory);

        return $this->wasteLogRepository->save($wasteLog);
    }

    /**
     * @return WasteLog[]
     */
    public function listWasteLogs(BarId $barId, ?DateTimeImmutable $from = null, ?DateTimeImmutable $to = null): array
    {
        if ($this->barInventoryRepository->findByBarId($barId) === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        if ($from !== null || $to !== null) {
            return $this->wasteLogRepository->findByBarIdAndDateRange(
                barId: $barId,
                from: $from ?? new DateTimeImmutable('@0'),
                to: $to ?? new DateTimeImmutable(),
            );
        }

        return $this->wasteLogRepository->findByBarId($barId);
    }
}
