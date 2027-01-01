<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Api\V1\CrudController;
use App\Services\Sales\CustomerService;
use Illuminate\Database\Eloquent\Model;

class CustomerController extends CrudController
{
    public function __construct(CustomerService $service)
    {
        parent::__construct($service);
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email',
            'address' => 'nullable|string|max:255',
        ];
    }
}
