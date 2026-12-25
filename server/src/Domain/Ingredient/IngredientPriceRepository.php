<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Ingredient;

use BarAssistant\Domain\Bar\BarId;

interface IngredientPriceRepository
{
    /**
     * First known price per ingredient, keyed by ingredient id. Ingredients without a price are absent.
     *
     * @param IngredientId[] $ingredientIds
     * @return array<int, IngredientPrice>
     */
    public function findByIngredientIds(BarId $barId, array $ingredientIds): array;

    /**
     * Name of the root ingredient of each given ingredient, keyed by ingredient id.
     *
     * @param IngredientId[] $ingredientIds
     * @return array<int, string>
     */
    public function findCategoryNames(BarId $barId, array $ingredientIds): array;
}
