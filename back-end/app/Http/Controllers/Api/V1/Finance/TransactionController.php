<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Api\V1\CrudController;
use App\Services\Finance\TransactionService;
use Illuminate\Database\Eloquent\Model;

class TransactionController extends CrudController
{
    public function __construct(TransactionService $service)
    {
        parent::__construct($service);
    }

    protected function rules(?Model $record): array
    {
        return [
            'date' => 'required|date',
            'type' => 'required|in:income,expense',
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|gt:0',
            'description' => 'nullable|string|max:255',
        ];
    }
}
