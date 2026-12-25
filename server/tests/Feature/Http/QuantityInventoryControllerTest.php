<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Tests\TestCase;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Foundation\Testing\RefreshDatabase;

class QuantityInventoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_quantity_inventory_flow(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);
        $bar = '/api/bars/' . $membership->bar_id;
        $ingredient = Ingredient::factory()->recycle($membership->bar)->create();

        $this->postJson($bar . '/inventory/ingredients/batch-store', [
            'ingredients' => [$ingredient->id],
            'quantities' => [['ingredient_id' => $ingredient->id, 'quantity' => 100, 'units' => 'ml', 'bottle_count' => 1, 'reorder_point' => 200, 'target_level' => 700]],
        ])->assertOk()->assertJsonPath('data.0.stock_level.quantity', 100);

        $this->getJson($bar . '/inventory/low-stock')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/bars/999999/inventory/low-stock')->assertNotFound();
        $this->getJson($bar . '/inventory/valuation')->assertOk()->assertJsonPath('data.items.0.priced', false);
        $this->getJson($bar . '/inventory/pour-cost-analytics')->assertOk();

        $session = $this->postJson($bar . '/counting-sessions', ['name' => 'Week 1'])->assertCreated()->json('data.id');
        $this->getJson($bar . '/counting-sessions')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($bar . '/counting-sessions/' . $session)->assertOk();
        $this->getJson($bar . '/counting-sessions/999999')->assertNotFound();
        $this->putJson($bar . '/counting-sessions/' . $session . '/items/' . $ingredient->id, ['quantity' => 40, 'units' => 'ml'])->assertOk();
        $this->postJson($bar . '/counting-sessions/' . $session . '/close')->assertOk()->assertJsonPath('data.items.0.usage', 60);
        $this->getJson($bar . '/inventory/cogs/' . $session)->assertOk()->assertJsonPath('data.items.0.priced', false);

        $this->postJson($bar . '/waste-logs', [
            'ingredient_id' => $ingredient->id, 'quantity' => 500, 'units' => 'ml', 'reason' => 'Dropped', 'category' => 'spillage',
        ])->assertCreated();
        $this->postJson($bar . '/waste-logs', [
            'ingredient_id' => $ingredient->id, 'quantity' => 5, 'units' => 'ml', 'reason' => 'x', 'category' => 'bogus',
        ])->assertUnprocessable();
        $this->getJson($bar . '/waste-logs?from=2020-01-01T00:00:00Z')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($bar . '/inventory/ingredients')->assertOk();
    }
}
