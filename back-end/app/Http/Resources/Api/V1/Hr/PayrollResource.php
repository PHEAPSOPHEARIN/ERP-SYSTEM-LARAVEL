<?php

namespace App\Http\Resources\Api\V1\Hr;

use App\Models\Payroll;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payroll */
class PayrollResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'employee_id' => $this->employee_id,
            'period' => $this->period,
            'basic' => $this->basic,
            'bonus' => $this->bonus,
            'deduction' => $this->deduction,
            'net' => $this->net,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'employee' => $this->whenLoaded('employee', fn () => new EmployeeResource($this->employee)),
        ];
    }
}
