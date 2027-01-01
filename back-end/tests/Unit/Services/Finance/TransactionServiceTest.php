<?php

namespace Tests\Unit\Services\Finance;

use App\Models\Transaction;
use App\Repositories\Finance\TransactionRepository;
use App\Services\Finance\TransactionService;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TransactionServiceTest extends TestCase
{
    public function test_system_entry_cannot_be_changed(): void
    {
        $transactions = $this->mock(TransactionRepository::class, fn (MockInterface $mock) => $mock->shouldReceive('findByUuid')->andReturn(new Transaction(['source' => 'invoice:1'])));

        $this->expectException(HttpException::class);

        (new TransactionService($transactions))->findMutable('any-uuid');
    }
}
