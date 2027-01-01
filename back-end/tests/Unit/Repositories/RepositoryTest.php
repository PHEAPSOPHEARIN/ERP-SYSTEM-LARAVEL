<?php

namespace Tests\Unit\Repositories;

use App\Models\Customer;
use App\Repositories\Sales\CustomerRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_newest_first_and_finds_by_uuid(): void
    {
        [$older, $newer] = Customer::factory()->count(2)->create()->all();
        $customers = new CustomerRepository;

        $this->assertSame([$newer->id, $older->id], $customers->all()->pluck('id')->all());
        $this->assertTrue($customers->findByUuid($older->uuid)->is($older));
        $this->assertSame(2, $customers->count());
    }

    public function test_unknown_uuid_is_not_found(): void
    {
        $this->expectException(ModelNotFoundException::class);

        (new CustomerRepository)->findByUuid('00000000-0000-0000-0000-000000000000');
    }
}
