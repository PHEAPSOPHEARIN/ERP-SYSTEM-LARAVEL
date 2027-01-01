<?php

namespace App\Repositories\Sales;

use App\Models\Customer;
use App\Repositories\Repository;

class CustomerRepository extends Repository
{
    protected string $model = Customer::class;
}
