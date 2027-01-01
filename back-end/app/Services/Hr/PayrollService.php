<?php

namespace App\Services\Hr;

use App\Models\Payroll;
use App\Repositories\Hr\EmployeeRepository;
use App\Repositories\Hr\PayrollRepository;
use App\Services\CrudService;
use App\Services\Finance\TransactionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PayrollService extends CrudService
{
    public function __construct(
        PayrollRepository $records,
        private EmployeeRepository $employees,
        private TransactionService $ledger,
    ) {
        parent::__construct($records);
    }

    public function pay(string $uuid): Payroll
    {
        return DB::transaction(function () use ($uuid): Payroll {
            $payroll = $this->records->lockByUuid($uuid, ['employee']);
            abort_if($payroll->status === 'paid', 422, 'Already paid.');
            $this->records->update($payroll, ['status' => 'paid']);
            $this->ledger->book('expense', 'Payroll', $payroll->net, "{$payroll->employee->name} ({$payroll->period})", "payroll:{$payroll->id}");

            return $payroll;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data, ?Model $record): array
    {
        // Basic pay is copied from the employee so later raises do not rewrite history.
        $data['basic'] = $record && $record->employee_id == $data['employee_id']
            ? $record->basic
            : $this->employees->find((int) $data['employee_id'])->salary;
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
}
