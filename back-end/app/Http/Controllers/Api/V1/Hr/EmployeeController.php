<?php

namespace App\Http\Controllers\Api\V1\Hr;

use App\Http\Controllers\Api\V1\CrudController;
use App\Services\Hr\EmployeeService;
use Illuminate\Database\Eloquent\Model;

class EmployeeController extends CrudController
{
    public function __construct(EmployeeService $service)
    {
        parent::__construct($service);
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => 'required|string|max:255',
            'position' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
            'salary' => 'required|numeric|min:0',
            'hired_at' => 'nullable|date',
            'status' => 'required|in:active,inactive',
        ];
    }
}
