<?php

namespace App\Services\Purchasing;

use App\Repositories\Purchasing\SupplierRepository;
use App\Services\CrudService;

class SupplierService extends CrudService
{
    public function __construct(SupplierRepository $records)
    {
        parent::__construct($records);
    }
}
