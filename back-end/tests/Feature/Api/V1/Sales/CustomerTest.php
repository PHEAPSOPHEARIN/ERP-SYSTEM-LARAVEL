<?php

namespace Tests\Feature\Api\V1\Sales;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_are_addressed_by_uuid_not_id(): void
    {
        $this->actAs('admin');
        $customer = $this->postJson('/api/v1/customers', ['name' => 'Sok'])->assertCreated()->json();

        $this->assertTrue(Str::isUuid($customer['uuid']));
        $this->patchJson("/api/v1/customers/{$customer['id']}", ['name' => 'Dara'])->assertNotFound();
        $this->patchJson("/api/v1/customers/{$customer['uuid']}", ['name' => 'Dara'])
            ->assertOk()->assertJsonPath('uuid', $customer['uuid']);
    }
}
