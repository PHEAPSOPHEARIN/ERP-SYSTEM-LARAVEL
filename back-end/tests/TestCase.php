<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    protected function actAs(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        Sanctum::actingAs($user);

        return $user;
    }

    /** Creates a product through the API, so opening stock is recorded. Returns its id. */
    protected function createProductWithStock(int $stock): int
    {
        return $this->postJson('/api/v1/products', [
            'sku' => "P{$stock}", 'name' => "Item {$stock}", 'unit' => 'pcs',
            'cost_price' => 5, 'sale_price' => 8, 'reorder_level' => 2, 'opening_stock' => $stock,
        ])->assertCreated()->json('id');
    }
}
