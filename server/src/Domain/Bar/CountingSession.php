<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use DateTimeImmutable;
use BarAssistant\Domain\Identity;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Exception\DomainException;

final class CountingSession implements Identity
{
    private ?CountingSessionId $id = null;

    /**
     * @param CountingSessionItem[] $items
     */
    private function __construct(
        private BarId $barId,
        private string $name,
        private DateTimeImmutable $startedAt,
        private ?DateTimeImmutable $closedAt = null,
        private array $items = [],
        private CountingSessionStatus $status = CountingSessionStatus::Open,
    ) {
        if (trim($name) === '') {
            throw new DomainException('Counting session name must not be empty.');
        }
    }

    public static function create(BarId $barId, string $name, DateTimeImmutable $startedAt): self
    {
        return new self(
            barId: $barId,
            name: $name,
            startedAt: $startedAt,
        );
    }

    /**
     * @param CountingSessionItem[] $items
     */
    public static function restore(
        BarId $barId,
        string $name,
        DateTimeImmutable $startedAt,
        ?DateTimeImmutable $closedAt,
        array $items,
        CountingSessionStatus $status,
    ): self {
        return new self(
            barId: $barId,
            name: $name,
            startedAt: $startedAt,
            closedAt: $closedAt,
            items: $items,
            status: $status,
        );
    }

    public function getId(): ?CountingSessionId
    {
        return $this->id;
    }

    public function setId(CountingSessionId $id): self
    {
        if ($this->isTransient() === false) {
            throw new DomainException('Cannot change the ID of an existing counting session');
        }

        $this->id = $id;

        return $this;
    }

    public function isTransient(): bool
    {
        return $this->id === null;
    }

    public function getBarId(): BarId
    {
        return $this->barId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getStartedAt(): DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getClosedAt(): ?DateTimeImmutable
    {
        return $this->closedAt;
    }

    public function getStatus(): CountingSessionStatus
    {
        return $this->status;
    }

    public function isOpen(): bool
    {
        return $this->status === CountingSessionStatus::Open;
    }

    /**
     * @return CountingSessionItem[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function findItem(IngredientId $ingredientId): ?CountingSessionItem
    {
        foreach ($this->items as $item) {
            if ($item->ingredientId->equals($ingredientId)) {
                return $item;
            }
        }

        return null;
    }

    public function addItem(IngredientId $ingredientId, StockLevel $openingLevel, ?StockLevel $closingLevel = null): void
    {
        if (!$this->isOpen()) {
            throw new DomainException('Cannot change a closed counting session.');
        }

        $this->items = array_values(array_filter(
            $this->items,
            static fn (CountingSessionItem $item): bool => !$item->ingredientId->equals($ingredientId)
        ));

        $this->items[] = new CountingSessionItem(
            ingredientId: $ingredientId,
            openingLevel: $openingLevel,
            closingLevel: $closingLevel,
        );
    }

    public function close(DateTimeImmutable $closedAt): void
    {
        if (!$this->isOpen()) {
            throw new DomainException('The counting session is already closed.');
        }

        foreach ($this->items as $item) {
            if ($item->closingLevel === null) {
                throw new DomainException('Every item must have a closing level before the counting session can be closed.');
            }
        }

        $this->closedAt = $closedAt;
        $this->status = CountingSessionStatus::Closed;
    }
}
