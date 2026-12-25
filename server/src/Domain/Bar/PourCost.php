<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use Brick\Math\RoundingMode;
use BarAssistant\Domain\Common\Price;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Exception\DomainException;

final readonly class PourCost
{
    private function __construct(private Price $costPerPour)
    {
    }

    public static function calculate(Price $ingredientPrice, AmountWithUnits $priceAmount, AmountWithUnits $pourAmount): self
    {
        if ($priceAmount->amountMin <= 0) {
            throw new DomainException('Price amount must be greater than 0.');
        }

        $pourInPriceUnits = $pourAmount;
        if ($pourAmount->units->value !== $priceAmount->units->value) {
            if (!$pourAmount->units->isConvertable() || !$priceAmount->units->isConvertable()) {
                throw new DomainException('Pour amount units cannot be converted to the price amount units.');
            }

            $pourInPriceUnits = $pourAmount->convertTo(toUnits: $priceAmount->units);
        }

        $money = $ingredientPrice->getMoney()->multipliedBy(
            that: $pourInPriceUnits->amountMin / $priceAmount->amountMin,
            roundingMode: RoundingMode::HALF_UP,
        );

        return new self(Price::createFromMinor(
            amountInMinor: $money->getMinorAmount()->toInt(),
            currency: $ingredientPrice->getCurrency(),
        ));
    }

    public function getCostPerPour(): Price
    {
        return $this->costPerPour;
    }

    public function equals(self $other): bool
    {
        return $this->costPerPour->getCurrency() === $other->costPerPour->getCurrency()
            && $this->costPerPour->getAsMinor() === $other->costPerPour->getAsMinor();
    }
}
