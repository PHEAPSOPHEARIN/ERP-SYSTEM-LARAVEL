<?php

namespace App\Services\Finance;

use App\Repositories\Finance\TransactionRepository;
use App\Services\CrudService;
use Illuminate\Database\Eloquent\Model;

class TransactionService extends CrudService
{
    public function __construct(TransactionRepository $records)
    {
        parent::__construct($records);
    }

    /** A ledger entry made by the system. `source` marks it as read-only. */
    public function book(string $type, string $category, float $amount, string $description, string $source): void
    {
        $this->records->create([
            'date' => now(), 'type' => $type, 'category' => $category, 'amount' => $amount,
            'description' => $description, 'source' => $source,
        ]);
    }

    protected function ensureMutable(Model $record): void
    {
        abort_if($record->source !== null, 422, 'This entry was created by the system and cannot be changed.');
    }
}
