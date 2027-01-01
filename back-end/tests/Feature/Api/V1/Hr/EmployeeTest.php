<?php

namespace Tests\Feature\Api\V1\Hr;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_add_change_and_remove_an_employee(): void
    {
        $this->actAs('manager');
        $fields = ['name' => 'Vanna', 'salary' => 300, 'status' => 'active'];
        $employee = $this->postJson('/api/v1/employees', $fields)->assertCreated()->json();

        $this->patchJson("/api/v1/employees/{$employee['uuid']}", ['salary' => 350] + $fields)->assertOk()->assertJsonPath('salary', 350);
        $this->getJson('/api/v1/employees')->assertOk()->assertJsonCount(1);
        $this->deleteJson("/api/v1/employees/{$employee['uuid']}")->assertNoContent();
    }
}
