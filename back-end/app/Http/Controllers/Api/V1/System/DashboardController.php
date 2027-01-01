<?php

namespace App\Http\Controllers\Api\V1\System;

use App\Http\Controllers\Controller;
use App\Services\System\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Request $request): array
    {
        return $this->dashboard->summary($request->user());
    }
}
