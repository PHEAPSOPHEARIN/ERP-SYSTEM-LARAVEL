<?php

namespace Tests\Unit\Repositories\Hr;

use App\Models\Employee;
use App\Repositories\Hr\EmployeeRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_only_active_employees(): void
    {
        Employee::factory()->create();
        Employee::factory()->inactive()->create();

        $this->assertSame(1, (new EmployeeRepository)->countActive());
    }
}
