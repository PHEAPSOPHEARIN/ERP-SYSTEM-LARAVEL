<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\Shipment;
use App\Models\Transaction;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = [
            'products' => Product::count(),
            'low_stock' => Product::whereColumn('stock_qty', '<=', 'reorder_level')->get(['id', 'sku', 'name', 'stock_qty']),
            'customers' => Customer::count(),
            'draft_orders' => SalesOrder::where('status', 'draft')->count(),
            'open_purchases' => PurchaseOrder::where('status', 'ordered')->count(),
            'pending_shipments' => Shipment::where('status', '!=', 'delivered')->count(),
        ];

        // Money and staff figures only for the roles that can open those modules.
        if (in_array($request->user()->role, ['super-admin', 'admin', 'manager'], true)) {
            $income = (float) Transaction::where('type', 'income')->sum('amount');
            $expense = (float) Transaction::where('type', 'expense')->sum('amount');
            $data += [
                'income' => round($income, 2),
                'expense' => round($expense, 2),
                'profit' => round($income - $expense, 2),
                'unpaid_invoices' => round((float) Invoice::where('status', 'unpaid')->sum('amount'), 2),
                'employees' => Employee::where('status', 'active')->count(),
            ];
        }

        return $data;
    }
}
