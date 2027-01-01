<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar;

use DateTimeImmutable;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\StockLevel;
use BarAssistant\Domain\Bar\VarianceReport;
use BarAssistant\Domain\Bar\CountingSession;
use BarAssistant\Domain\Bar\CountingSessionId;
use BarAssistant\Domain\Bar\CountingSessionStatus;
use BarAssistant\Domain\Bar\VarianceReportItem;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Exception\DomainException;
use BarAssistant\Domain\Bar\BarInventoryRepository;
use BarAssistant\Domain\Bar\CountingSessionRepository;
use BarAssistant\Application\Bar\DTO\RecordCountRequest;
use BarAssistant\Application\Exception\EntityNotFoundException;

final readonly class CountingSessionService
{
    public function __construct(
        private BarInventoryRepository $barInventoryRepository,
        private CountingSessionRepository $countingSessionRepository,
    ) {
    }

    public function startSession(BarId $barId, string $name): CountingSession
    {
        $barInventory = $this->barInventoryRepository->findByBarId($barId);
        if ($barInventory === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        if ($this->countingSessionRepository->findOpenByBarId($barId) !== null) {
            throw new DomainException('A counting session is already open for this bar');
        }

        $defaultStockLevel = StockLevel::create(quantity: 0.0, units: Unit::from('ml'));
        $session = CountingSession::create(barId: $barId, name: $name, startedAt: new DateTimeImmutable());
        foreach ($barInventory->getInStockIngredients() as $item) {
            $session->addItem(ingredientId: $item->ingredientId, openingLevel: $item->stockLevel ?? $defaultStockLevel);
        }

        return $this->countingSessionRepository->save($session);
    }

    public function recordCount(RecordCountRequest $request): CountingSession
    {
        $session = $this->getSession(barId: new BarId($request->barId), sessionId: new CountingSessionId($request->sessionId));

        $ingredientId = new IngredientId($request->ingredientId);
        $item = $session->findItem($ingredientId);
        if ($item === null) {
            throw new DomainException('The ingredient is not part of this counting session');
        }

        $session->addItem(
            ingredientId: $ingredientId,
            openingLevel: $item->openingLevel,
            closingLevel: StockLevel::create(
                quantity: $request->quantity,
                units: Unit::from($request->units),
                bottleCount: $request->bottleCount,
            ),
        );

        return $this->countingSessionRepository->save($session);
    }

    public function closeSession(BarId $barId, CountingSessionId $sessionId): VarianceReport
    {
        $session = $this->getSession(barId: $barId, sessionId: $sessionId);
        $barInventory = $this->barInventoryRepository->findByBarId($barId);
        if ($barInventory === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        $report = $this->buildVarianceReport(session: $session);

        $session->close(new DateTimeImmutable());

        foreach ($session->getItems() as $item) {
            $inventoryItem = $barInventory->findIngredient($item->ingredientId);
            if ($inventoryItem === null || $item->closingLevel === null) {
                continue;
            }

            $barInventory->putIngredient(
                ingredientId: $item->ingredientId,
                status: $inventoryItem->ingredientStatus,
                stockLevel: $item->closingLevel,
                parLevel: $inventoryItem->parLevel,
            );
        }

        $this->countingSessionRepository->save($session);
        $this->barInventoryRepository->save($barInventory);

        return $report;
    }

    public function getSession(BarId $barId, CountingSessionId $sessionId): CountingSession
    {
        $session = $this->countingSessionRepository->findById($sessionId);
        if ($session === null || !$session->getBarId()->equals($barId)) {
            throw new EntityNotFoundException('The counting session was not found');
        }

        return $session;
    }

    /**
     * @return CountingSession[]
     */
    public function listSessions(BarId $barId): array
    {
        if ($this->barInventoryRepository->findByBarId($barId) === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        return $this->countingSessionRepository->findByBarId($barId);
    }

    public function deleteSession(BarId $barId, CountingSessionId $sessionId): void
    {
        $session = $this->getSession(barId: $barId, sessionId: $sessionId);

        if ($session->getStatus() !== CountingSessionStatus::Open) {
            throw new DomainException('Only open counting sessions can be deleted');
        }

        $this->countingSessionRepository->delete($sessionId);
    }

    /**
     * Variance report of a session whose items all have a closing level.
     */
    public function getVarianceReport(BarId $barId, CountingSessionId $sessionId): VarianceReport
    {
        return $this->buildVarianceReport(session: $this->getSession(barId: $barId, sessionId: $sessionId));
    }

    private function buildVarianceReport(CountingSession $session): VarianceReport
    {
        $sessionId = $session->getId();
        if ($sessionId === null) {
            throw new DomainException('The counting session has not been saved');
        }

        $items = [];
        foreach ($session->getItems() as $item) {
            if ($item->closingLevel === null) {
                throw new DomainException('Every item must have a closing level before the counting session can be closed.');
            }

            $items[] = VarianceReportItem::fromLevels(
                ingredientId: $item->ingredientId,
                opening: $item->openingLevel,
                closing: $item->closingLevel,
            );
        }

        return new VarianceReport(sessionId: $sessionId, items: $items, generatedAt: new DateTimeImmutable());
    }
}
