<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use DateTimeImmutable;
use BarAssistant\Domain\Identity;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Exception\DomainException;

final class WasteLog implements Identity
{
    private ?WasteLogId $id = null;

    private function __construct(
        private BarId $barId,
        private IngredientId $ingredientId,
        private StockLevel $amount,
        private string $reason,
        private WasteLogCategory $category,
        private ?string $notes,
        private DateTimeImmutable $createdAt,
    ) {
        if (trim($reason) === '') {
            throw new DomainException('Waste reason must not be empty.');
        }
    }

    public static function create(
        BarId $barId,
        IngredientId $ingredientId,
        StockLevel $amount,
        string $reason,
        string $category,
        ?string $notes = null,
        ?DateTimeImmutable $createdAt = null,
    ): self {
        $wasteCategory = WasteLogCategory::tryFrom($category);
        if ($wasteCategory === null) {
            throw new DomainException(sprintf(
                'Waste category must be one of: %s.',
                implode(', ', array_map(static fn (WasteLogCategory $case): string => $case->value, WasteLogCategory::cases())),
            ));
        }

        return new self(
            barId: $barId,
            ingredientId: $ingredientId,
            amount: $amount,
            reason: $reason,
            category: $wasteCategory,
            notes: $notes,
            createdAt: $createdAt ?? new DateTimeImmutable(),
        );
    }

    public function getId(): ?WasteLogId
    {
        return $this->id;
    }

    public function setId(WasteLogId $id): self
    {
        if ($this->isTransient() === false) {
            throw new DomainException('Cannot change the ID of an existing waste log');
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

    public function getIngredientId(): IngredientId
    {
        return $this->ingredientId;
    }

    public function getAmount(): StockLevel
    {
        return $this->amount;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getCategory(): WasteLogCategory
    {
        return $this->category;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
