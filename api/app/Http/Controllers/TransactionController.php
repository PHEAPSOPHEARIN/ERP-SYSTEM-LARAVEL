<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;

class TransactionController extends CrudController
{
    protected string $model = Transaction::class;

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

    protected function ensureMutable(Model $record): void
    {
        abort_if($record->source !== null, 422, 'This entry was created by the system and cannot be changed.');
    }
}
