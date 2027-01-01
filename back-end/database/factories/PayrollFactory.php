<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payroll>
 */
class PayrollFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'period' => now()->format('Y-m'),
            'basic' => fn (array $attributes): float => Employee::findOrFail($attributes['employee_id'])->salary,
            'bonus' => 0,
            'deduction' => 0,
            'net' => fn (array $attributes): float => round($attributes['basic'] + $attributes['bonus'] - $attributes['deduction'], 2),
            'status' => 'pending',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => ['status' => 'paid']);
    }
}
