<?php

namespace App\Repositories\Finance;

use App\Models\Transaction;
use App\Repositories\Repository;

class TransactionRepository extends Repository
{
    protected string $model = Transaction::class;

    public function totalOfType(string $type): float
    {
        return (float) Transaction::where('type', $type)->sum('amount');
    }
}
