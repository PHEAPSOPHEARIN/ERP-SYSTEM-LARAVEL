<?php

namespace Tests\Unit\Services;

use App\Models\Customer;
use App\Repositories\Sales\CustomerRepository;
use App\Services\Sales\CustomerService;
use Illuminate\Database\QueryException;
use Mockery\MockInterface;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CrudServiceTest extends TestCase
{
    public function test_deleting_a_record_that_is_in_use_is_a_conflict(): void
    {
        $customers = $this->mock(CustomerRepository::class, function (MockInterface $mock): void {
            $mock->shouldReceive('findByUuid')->andReturn(new Customer);
            $mock->shouldReceive('delete')->andThrow(new QueryException('sqlite', 'delete', [], new PDOException('foreign key', 23000)));
        });

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('used by other records');

        (new CustomerService($customers))->delete('any-uuid');
    }
}
