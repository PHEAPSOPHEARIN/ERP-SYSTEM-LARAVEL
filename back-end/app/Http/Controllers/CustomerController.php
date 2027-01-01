<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;

class CustomerController extends CrudController
{
    protected string $model = Customer::class;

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
