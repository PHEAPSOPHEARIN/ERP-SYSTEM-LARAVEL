<?php

namespace Tests\Feature\Api\V1\Hr;

use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpaid_payroll_keeps_its_basic_pay_when_edited(): void
    {
        $this->actAs('manager');
        $payroll = Payroll::factory()->create(['basic' => 500, 'net' => 500]);

        $this->patchJson("/api/v1/payrolls/{$payroll->uuid}", ['employee_id' => $payroll->employee_id, 'period' => $payroll->period, 'bonus' => 10])
            ->assertOk()->assertJsonPath('basic', 500)->assertJsonPath('net', 510)->assertJsonPath('employee.id', $payroll->employee_id);

        $employee = Employee::factory()->create(['salary' => 100]);
        $this->postJson('/api/v1/payrolls', ['employee_id' => $employee->id, 'period' => '2027-02', 'deduction' => 200])->assertStatus(422);
    }
}
