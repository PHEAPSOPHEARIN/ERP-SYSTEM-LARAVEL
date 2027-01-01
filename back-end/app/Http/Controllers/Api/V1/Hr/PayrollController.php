<?php

namespace App\Http\Controllers\Api\V1\Hr;

use App\Http\Controllers\Api\V1\CrudController;
use App\Models\Payroll;
use App\Services\Hr\PayrollService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PayrollController extends CrudController
{
    public function __construct(private PayrollService $payrolls)
    {
        parent::__construct($payrolls);
    }

    protected function rules(?Model $record): array
    {
        return [
            'employee_id' => ['required', 'exists:employees,id'],
            'period' => [
                'required', 'date_format:Y-m',
                Rule::unique('payrolls')->where('employee_id', request('employee_id'))->ignore($record),
            ],
            'bonus' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
        ];
    }

    public function pay(string $uuid): Payroll
    {
        return $this->payrolls->pay($uuid);
    }
}
