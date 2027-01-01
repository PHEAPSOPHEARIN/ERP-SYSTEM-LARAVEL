<?php

namespace Tests\Unit\Services\Hr;

use App\Models\Employee;
use App\Models\Payroll;
use App\Repositories\Hr\EmployeeRepository;
use App\Repositories\Hr\PayrollRepository;
use App\Services\Finance\TransactionService;
use App\Services\Hr\PayrollService;
use Mockery\MockInterface;
use Tests\TestCase;

class PayrollServiceTest extends TestCase
{
    public function test_net_pay_is_salary_plus_bonus_less_deduction(): void
    {
        $employees = $this->mock(EmployeeRepository::class, fn (MockInterface $mock) => $mock->shouldReceive('find')->with(1)->andReturn(new Employee(['salary' => 300])));
        $payrolls = $this->mock(PayrollRepository::class, function (MockInterface $mock): void {
            $mock->shouldReceive('create')->once()->withArgs(fn (array $data): bool => $data['basic'] === 300.0 && $data['net'] === 310.0)->andReturn(new Payroll);
            $mock->shouldReceive('fresh')->andReturn(new Payroll);
        });

        (new PayrollService($payrolls, $employees, $this->mock(TransactionService::class)))
            ->create(['employee_id' => 1, 'period' => '2027-01', 'bonus' => 20, 'deduction' => 10]);
    }
}
