<?php

namespace App\Http\Requests\Api\V1\Inventory;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdjustStockRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['qty' => 'required|integer|not_in:0', 'note' => 'required|string|max:255'];
    }
}
