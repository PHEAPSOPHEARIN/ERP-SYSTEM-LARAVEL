<?php

namespace App\Http\Requests\Api\V1\Hr;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EmployeeRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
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
