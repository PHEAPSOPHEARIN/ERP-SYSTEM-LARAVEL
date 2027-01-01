<?php

namespace Tests\Unit\Services\System;

use App\Models\User;
use App\Services\System\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_gets_no_money_figures(): void
    {
        $summary = app(DashboardService::class)->summary(new User(['role' => 'viewer']));

        $this->assertArrayHasKey('low_stock', $summary);
        $this->assertArrayNotHasKey('income', $summary);
    }
}
