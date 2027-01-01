<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PayrollController extends CrudController
{
    protected string $model = Payroll::class;

    protected array $with = ['employee'];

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

    protected function prepare(array $data, ?Model $record): array
    {
        // Basic pay is copied from the employee so later raises do not rewrite history.
        $data['basic'] = $record && $record->employee_id == $data['employee_id']
            ? $record->basic
            : Employee::findOrFail($data['employee_id'])->salary;
        $data['bonus'] = (float) ($data['bonus'] ?? 0);
        $data['deduction'] = (float) ($data['deduction'] ?? 0);
        $data['net'] = round($data['basic'] + $data['bonus'] - $data['deduction'], 2);
        abort_if($data['net'] < 0, 422, 'Deduction is larger than the pay.');

        return $data;
    }

    protected function ensureMutable(Model $record): void
    {
        abort_if($record->status === 'paid', 422, 'A paid payroll cannot be changed.');
    }

    public function pay(int $id)
    {
        return DB::transaction(function () use ($id) {
            $payroll = Payroll::with('employee')->lockForUpdate()->findOrFail($id);
            abort_if($payroll->status === 'paid', 422, 'Already paid.');
            $payroll->update(['status' => 'paid']);
            Transaction::create([
                'date' => now(), 'type' => 'expense', 'category' => 'Payroll', 'amount' => $payroll->net,
                'description' => "{$payroll->employee->name} ({$payroll->period})", 'source' => "payroll:{$payroll->id}",
            ]);

            return $payroll;
        });
    }
}
