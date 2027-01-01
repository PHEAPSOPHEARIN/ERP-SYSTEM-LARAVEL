<?php

namespace App\Services\System;

use App\Models\User;
use App\Repositories\Finance\InvoiceRepository;
use App\Repositories\Finance\TransactionRepository;
use App\Repositories\Hr\EmployeeRepository;
use App\Repositories\Inventory\ProductRepository;
use App\Repositories\Purchasing\PurchaseOrderRepository;
use App\Repositories\Sales\CustomerRepository;
use App\Repositories\Sales\SalesOrderRepository;
use App\Repositories\Sales\ShipmentRepository;

class DashboardService
{
    public function __construct(
        private ProductRepository $products,
        private CustomerRepository $customers,
        private SalesOrderRepository $salesOrders,
        private PurchaseOrderRepository $purchaseOrders,
        private ShipmentRepository $shipments,
        private TransactionRepository $transactions,
        private InvoiceRepository $invoices,
        private EmployeeRepository $employees,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $data = [
            'products' => $this->products->count(),
            'low_stock' => $this->products->lowStock(),
            'customers' => $this->customers->count(),
            'draft_orders' => $this->salesOrders->countDraft(),
            'open_purchases' => $this->purchaseOrders->countOpen(),
            'pending_shipments' => $this->shipments->countUndelivered(),
        ];

        // Money and staff figures only for the roles that can open those modules.
        if (in_array($user->role, ['super-admin', 'admin', 'manager'], true)) {
            $income = $this->transactions->totalOfType('income');
            $expense = $this->transactions->totalOfType('expense');
            $data += [
                'income' => round($income, 2),
                'expense' => round($expense, 2),
                'profit' => round($income - $expense, 2),
                'unpaid_invoices' => round($this->invoices->unpaidTotal(), 2),
                'employees' => $this->employees->countActive(),
            ];
        }

        return $data;
    }
}
