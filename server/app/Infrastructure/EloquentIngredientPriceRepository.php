<?php

declare(strict_types=1);

namespace Kami\Cocktail\Infrastructure;

use BarAssistant\Domain\Bar\BarId;
use Illuminate\Support\Facades\DB;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Price;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Ingredient\IngredientPrice;
use BarAssistant\Domain\Ingredient\PriceCategoryId;
use BarAssistant\Domain\Ingredient\IngredientPriceRepository;

final class EloquentIngredientPriceRepository implements IngredientPriceRepository
{
    public function findByIngredientIds(BarId $barId, array $ingredientIds): array
    {
        if ($ingredientIds === []) {
            return [];
        }

        $rows = DB::table('ingredient_prices')
            ->join('price_categories', 'price_categories.id', '=', 'ingredient_prices.price_category_id')
            ->where('price_categories.bar_id', $barId->value)
            ->whereIn('ingredient_prices.ingredient_id', array_map(static fn (IngredientId $id): int => $id->value, $ingredientIds))
            ->orderBy('ingredient_prices.id')
            ->select([
                'ingredient_prices.ingredient_id',
                'ingredient_prices.price_category_id',
                'ingredient_prices.price',
                'ingredient_prices.amount',
                'ingredient_prices.units',
                'ingredient_prices.description',
                'price_categories.currency',
            ])
            ->get();

        $prices = [];
        foreach ($rows as $row) {
            $ingredientId = (int) $row->ingredient_id;
            if (isset($prices[$ingredientId])) {
                continue;
            }

            $prices[$ingredientId] = IngredientPrice::create(
                priceCategoryId: new PriceCategoryId((int) $row->price_category_id),
                price: Price::createFromMinor(amountInMinor: (int) $row->price, currency: (string) $row->currency),
                amountWithUnits: AmountWithUnits::from(amountMin: (float) $row->amount, units: Unit::from((string) $row->units)),
                description: $row->description,
            );
        }

        return $prices;
    }

    public function findCategoryNames(BarId $barId, array $ingredientIds): array
    {
        if ($ingredientIds === []) {
            return [];
        }

        $ingredients = DB::table('ingredients')
            ->where('bar_id', $barId->value)
            ->whereIn('id', array_map(static fn (IngredientId $id): int => $id->value, $ingredientIds))
            ->select(['id', 'name', 'materialized_path'])
            ->get();

        $rootIds = [];
        $rootIdByIngredient = [];
        foreach ($ingredients as $ingredient) {
            // Path looks like "1/4/"; the first segment is the root ingredient. Root ingredients have no path.
            $rootId = $ingredient->materialized_path === null
                ? (int) $ingredient->id
                : (int) explode('/', (string) $ingredient->materialized_path)[0];
            $rootIdByIngredient[(int) $ingredient->id] = $rootId;
            $rootIds[] = $rootId;
        }

        $rootNames = DB::table('ingredients')
            ->where('bar_id', $barId->value)
            ->whereIn('id', array_values(array_unique($rootIds)))
            ->pluck('name', 'id');

        $names = [];
        foreach ($rootIdByIngredient as $ingredientId => $rootId) {
            $name = $rootNames[$rootId] ?? null;
            if ($name !== null) {
                $names[$ingredientId] = (string) $name;
            }
        }

        return $names;
    }
}
