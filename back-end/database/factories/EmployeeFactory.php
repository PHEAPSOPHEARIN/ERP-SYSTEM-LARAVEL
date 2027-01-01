<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'position' => fake()->jobTitle(),
            'department' => fake()->randomElement(['Sales', 'Finance', 'Warehouse', 'HR']),
            'phone' => fake()->numerify('0## ### ###'),
            'salary' => fake()->numberBetween(200, 2000),
            'hired_at' => fake()->dateTimeBetween('-5 years'),
            'status' => 'active',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => 'inactive']);
    }
}
