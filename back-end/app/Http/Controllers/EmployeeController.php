<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Model;

class EmployeeController extends CrudController
{
    protected string $model = Employee::class;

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
