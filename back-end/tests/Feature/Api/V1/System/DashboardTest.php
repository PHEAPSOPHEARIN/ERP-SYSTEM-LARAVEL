<?php

namespace Tests\Feature\Api\V1\System;

use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_money_to_managers(): void
    {
        $low = Product::factory()->lowStock()->create();
        Transaction::factory()->income()->create(['amount' => 100]);
        Transaction::factory()->expense()->create(['amount' => 40]);

        $this->actAs('manager');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('low_stock.0.id', $low->id)->assertJsonPath('profit', 60);
    }
}
