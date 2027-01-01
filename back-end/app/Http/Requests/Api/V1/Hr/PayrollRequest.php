<?php

namespace App\Http\Requests\Api\V1\Hr;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayrollRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'exists:employees,id'],
            'period' => [
                'required', 'date_format:Y-m',
                Rule::unique('payrolls')->where('employee_id', $this->input('employee_id'))->ignore($this->route('uuid'), 'uuid'),
            ],
            'bonus' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
        ];
    }
}
