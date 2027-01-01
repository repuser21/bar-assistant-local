<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar;

use DateTimeImmutable;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\StockLevel;
use BarAssistant\Domain\Bar\PourCost;
use BarAssistant\Domain\Common\Price;
use BarAssistant\Domain\Bar\CountingSessionId;
use BarAssistant\Domain\Bar\VarianceReportItem;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Application\Bar\DTO\COGSReport;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Exception\DomainException;
use BarAssistant\Domain\Bar\BarInventoryRepository;
use BarAssistant\Domain\Ingredient\IngredientPrice;
use BarAssistant\Application\Bar\DTO\COGSReportItem;
use BarAssistant\Application\Bar\DTO\SittingValueItem;
use BarAssistant\Domain\Bar\CountingSessionRepository;
use BarAssistant\Application\Bar\DTO\PourCostAnalytics;
use BarAssistant\Application\Bar\DTO\SittingValueReport;
use BarAssistant\Application\Bar\DTO\PourCostCategoryItem;
use BarAssistant\Domain\Ingredient\IngredientPriceRepository;
use BarAssistant\Application\Exception\EntityNotFoundException;

final readonly class InventoryValuationService
{
    private const string FALLBACK_CURRENCY = 'USD';

    public function __construct(
        private BarInventoryRepository $barInventoryRepository,
        private CountingSessionRepository $countingSessionRepository,
        private IngredientPriceRepository $ingredientPriceRepository,
    ) {
    }

    public function calculateCOGS(CountingSessionId $id, ?string $defaultCurrency = null): COGSReport
    {
        $session = $this->countingSessionRepository->findById($id);
        if ($session === null) {
            throw new EntityNotFoundException('The counting session was not found');
        }

        if ($session->isOpen()) {
            throw new DomainException('COGS can only be calculated for a closed counting session');
        }

        $barId = $session->getBarId();
        $ingredientIds = array_map(
            static fn ($item): IngredientId => $item->ingredientId,
            $session->getItems(),
        );
        $prices = $this->ingredientPriceRepository->findByIngredientIds(barId: $barId, ingredientIds: $ingredientIds);
        $categories = $this->ingredientPriceRepository->findCategoryNames(barId: $barId, ingredientIds: $ingredientIds);
        $currency = $this->resolveCurrency($prices, $defaultCurrency);

        $items = [];
        $totalMinor = 0;
        foreach ($session->getItems() as $item) {
            if ($item->closingLevel === null) {
                continue;
            }

            $variance = VarianceReportItem::fromLevels(
                ingredientId: $item->ingredientId,
                opening: $item->openingLevel,
                closing: $item->closingLevel,
            );
            // Stock that grew during the session is not a cost of goods sold
            $usage = max(0.0, $variance->usage);
            $units = $item->openingLevel->units;

            $price = $prices[$item->ingredientId->value] ?? null;
            $unitCost = $price !== null ? $this->costOf(price: $price, quantity: 1.0, units: $units, currency: $currency) : null;
            $totalCost = $price !== null ? $this->costOf(price: $price, quantity: $usage, units: $units, currency: $currency) : null;
            $priced = $unitCost !== null && $totalCost !== null;

            if ($priced) {
                $totalMinor += $totalCost->getAsMinor();
            }

            $items[] = new COGSReportItem(
                ingredientId: $item->ingredientId,
                usageQuantity: $usage,
                units: $units,
                unitCost: $unitCost ?? Price::createFromMinor(amountInMinor: 0, currency: $currency),
                totalCost: $totalCost ?? Price::createFromMinor(amountInMinor: 0, currency: $currency),
                category: $categories[$item->ingredientId->value] ?? null,
                priced: $priced,
            );
        }

        return new COGSReport(
            sessionId: $id,
            totalCOGS: Price::createFromMinor(amountInMinor: $totalMinor, currency: $currency),
            items: $items,
            generatedAt: new DateTimeImmutable(),
        );
    }

    public function calculateSittingValue(BarId $barId, ?string $defaultCurrency = null): SittingValueReport
    {
        $barInventory = $this->barInventoryRepository->findByBarId($barId);
        if ($barInventory === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        $stocked = $barInventory->getInStockIngredients();
        $ingredientIds = array_map(static fn ($item): IngredientId => $item->ingredientId, $stocked);
        $prices = $this->ingredientPriceRepository->findByIngredientIds(barId: $barId, ingredientIds: $ingredientIds);
        $currency = $this->resolveCurrency($prices, $defaultCurrency);

        $items = [];
        $totalMinor = 0;
        $totalBottles = 0;
        $defaultStockLevel = StockLevel::create(quantity: 0.0, units: Unit::from('ml'));
        foreach ($stocked as $item) {
            $stockLevel = $item->stockLevel ?? $defaultStockLevel;

            $totalBottles += $stockLevel->bottleCount ?? 0;

            $price = $prices[$item->ingredientId->value] ?? null;
            $unitPrice = $price !== null ? $this->costOf(price: $price, quantity: 1.0, units: $stockLevel->units, currency: $currency) : null;
            $lineValue = $price !== null ? $this->costOf(price: $price, quantity: $stockLevel->quantity, units: $stockLevel->units, currency: $currency) : null;
            $priced = $unitPrice !== null && $lineValue !== null;

            if ($priced) {
                $totalMinor += $lineValue->getAsMinor();
            }

            $items[] = new SittingValueItem(
                ingredientId: $item->ingredientId,
                stockLevel: $stockLevel,
                unitPrice: $unitPrice ?? Price::createFromMinor(amountInMinor: 0, currency: $currency),
                lineValue: $lineValue ?? Price::createFromMinor(amountInMinor: 0, currency: $currency),
                priced: $priced,
            );
        }

        return new SittingValueReport(
            barId: $barId,
            totalValue: Price::createFromMinor(amountInMinor: $totalMinor, currency: $currency),
            totalBottles: $totalBottles,
            totalItems: count($items),
            items: $items,
            generatedAt: new DateTimeImmutable(),
        );
    }

    /**
     * Cost by category of the most recently closed counting session. Revenue is unknown until POS data exists,
     * so the pour cost percentage is 0 for every category.
     */
    public function getPourCostAnalytics(BarId $barId, ?string $defaultCurrency = null): PourCostAnalytics
    {
        if ($this->barInventoryRepository->findByBarId($barId) === null) {
            throw new EntityNotFoundException('The bar was not found');
        }

        $latestClosed = null;
        foreach ($this->countingSessionRepository->findByBarId($barId) as $session) {
            $closedAt = $session->getClosedAt();
            if ($session->isOpen() || $session->getId() === null || $closedAt === null) {
                continue;
            }

            if ($latestClosed === null || $closedAt > $latestClosed->getClosedAt()) {
                $latestClosed = $session;
            }
        }

        $sessionId = $latestClosed?->getId();
        if ($sessionId === null) {
            return new PourCostAnalytics(barId: $barId, blendedPourCostPercent: 0.0, categories: []);
        }

        $report = $this->calculateCOGS(id: $sessionId, defaultCurrency: $defaultCurrency);

        $minorByCategory = [];
        foreach ($report->items as $item) {
            if (!$item->priced) {
                continue;
            }

            $category = $item->category ?? 'Uncategorised';
            $minorByCategory[$category] = ($minorByCategory[$category] ?? 0) + $item->totalCost->getAsMinor();
        }

        $currency = $report->totalCOGS->getCurrency();
        $categories = [];
        foreach ($minorByCategory as $category => $minor) {
            $categories[] = new PourCostCategoryItem(
                category: (string) $category,
                pourCostPercent: 0.0,
                revenue: null,
                cost: Price::createFromMinor(amountInMinor: $minor, currency: $currency),
            );
        }

        return new PourCostAnalytics(barId: $barId, blendedPourCostPercent: 0.0, categories: $categories);
    }

    /**
     * Cost of a quantity of an ingredient, or null when the price cannot be applied to the units or is in another currency.
     */
    private function costOf(IngredientPrice $price, float $quantity, Unit $units, string $currency): ?Price
    {
        if ($price->getPrice()->getCurrency() !== $currency) {
            return null;
        }

        try {
            return PourCost::calculate(
                ingredientPrice: $price->getPrice(),
                priceAmount: $price->getAmountWithUnits(),
                pourAmount: AmountWithUnits::from(amountMin: $quantity, units: $units),
            )->getCostPerPour();
        } catch (DomainException) {
            return null;
        }
    }

    /**
     * @param array<int, IngredientPrice> $prices
     */
    private function resolveCurrency(array $prices, ?string $defaultCurrency = null): string
    {
        foreach ($prices as $price) {
            return $price->getPrice()->getCurrency();
        }

        return $defaultCurrency ?? self::FALLBACK_CURRENCY;
    }
}
