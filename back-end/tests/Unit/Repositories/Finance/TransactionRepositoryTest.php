<?php

namespace Tests\Unit\Repositories\Finance;

use App\Models\Transaction;
use App\Repositories\Finance\TransactionRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_totals_one_type_at_a_time(): void
    {
        Transaction::factory()->income()->create(['amount' => 100]);
        Transaction::factory()->income()->create(['amount' => 50]);
        Transaction::factory()->expense()->create(['amount' => 40]);

        $this->assertSame(150.0, (new TransactionRepository)->totalOfType('income'));
    }
}
