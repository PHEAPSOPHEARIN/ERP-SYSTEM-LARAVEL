<?php

namespace App\Services\Sales;

use App\Repositories\Sales\CustomerRepository;
use App\Services\CrudService;

class CustomerService extends CrudService
{
    public function __construct(CustomerRepository $records)
    {
        parent::__construct($records);
    }
}
