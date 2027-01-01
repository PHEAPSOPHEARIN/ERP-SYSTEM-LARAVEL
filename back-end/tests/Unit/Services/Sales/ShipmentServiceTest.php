<?php

namespace Tests\Unit\Services\Sales;

use App\Models\Shipment;
use App\Repositories\Sales\ShipmentRepository;
use App\Services\Sales\ShipmentService;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ShipmentServiceTest extends TestCase
{
    public function test_pending_shipment_cannot_be_delivered(): void
    {
        $shipments = $this->mock(ShipmentRepository::class, function (MockInterface $mock): void {
            $mock->shouldReceive('lockByUuid')->andReturn(new Shipment(['status' => 'pending']));
            $mock->shouldNotReceive('update');
        });

        $this->expectException(HttpException::class);

        (new ShipmentService($shipments))->deliver('any-uuid');
    }
}
