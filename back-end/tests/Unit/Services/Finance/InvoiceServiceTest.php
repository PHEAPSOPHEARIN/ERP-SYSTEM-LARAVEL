<?php

namespace Tests\Unit\Services\Finance;

use App\Models\Invoice;
use App\Repositories\Finance\InvoiceRepository;
use App\Services\Finance\InvoiceService;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class InvoiceServiceTest extends TestCase
{
    public function test_paid_invoice_cannot_be_paid_again(): void
    {
        $invoices = $this->mock(InvoiceRepository::class, function (MockInterface $mock): void {
            $mock->shouldReceive('lockByUuid')->andReturn(new Invoice(['status' => 'paid']));
            $mock->shouldNotReceive('update');
        });

        $this->expectException(HttpException::class);

        (new InvoiceService($invoices))->pay('any-uuid');
    }
}
