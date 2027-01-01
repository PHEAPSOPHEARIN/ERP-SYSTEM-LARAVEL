<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Supplier;
use App\Services\Finance\InvoiceService;
use App\Services\Finance\TransactionService;
use App\Services\Hr\EmployeeService;
use App\Services\Hr\PayrollService;
use App\Services\Inventory\ProductService;
use App\Services\Purchasing\PurchaseOrderService;
use App\Services\Purchasing\SupplierService;
use App\Services\Sales\CustomerService;
use App\Services\Sales\SalesOrderService;
use App\Services\Sales\ShipmentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Six months of sample business history for an IT and office supplier.
 * Every record goes through the services, so stock, invoices, shipments and
 * the ledger agree with each other. All names and contacts are made up.
 *
 * Run with: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    private CarbonImmutable $today;

    public function run(): void
    {
        if (Product::exists() || Customer::exists() || Supplier::exists() || Employee::exists()) {
            $this->command?->warn('Business data already exists, nothing was added.');

            return;
        }

        // Seeding runs unguarded; the services expect non-fillable input such as opening_stock to be dropped.
        Model::reguard();

        $this->today = CarbonImmutable::now();
        mt_srand(2026);

        try {
            DB::transaction(function (): void {
                $this->travelTo($this->today->startOfMonth()->subMonths(6));

                $suppliers = $this->suppliers();
                $products = $this->products($suppliers);
                $customers = $this->customers();
                $employees = $this->employees();

                for ($monthsAgo = 6; $monthsAgo >= 1; $monthsAgo--) {
                    $month = $this->today->startOfMonth()->subMonths($monthsAgo);

                    $this->restock($month->addDays(1), $products, receive: true);
                    $this->expenses($month);
                    $this->sales($month, $customers, $products, from: 1, to: 13);
                    $this->restock($month->addDays(14), $products, receive: $monthsAgo > 1);
                    $this->sales($month, $customers, $products, from: 14, to: 31);
                    $this->payroll($month, $employees, pay: $monthsAgo > 1);
                }

                $this->openOrders($customers, $products);
            });
        } finally {
            Carbon::setTestNow();
            mt_srand();
        }
    }

    /** Dates the records written next; never later than the real present. */
    private function travelTo(CarbonImmutable $moment): void
    {
        Carbon::setTestNow($moment->min($this->today));
    }

    /**
     * @return array<string, int> supplier id by short key
     */
    private function suppliers(): array
    {
        $service = app(SupplierService::class);
        $rows = [
            'computers' => ['Mekong Tech Distribution', '012 000 201', 'sales@mekongtech.example.com', 'Street 271, Toul Kork, Phnom Penh'],
            'network' => ['Angkor Network Supply', '012 000 202', 'orders@angkornet.example.com', 'Street 2004, Sen Sok, Phnom Penh'],
            'office' => ['Tonle Sap Office Wholesale', '012 000 203', 'info@tonlesapoffice.example.com', 'National Road 5, Russey Keo, Phnom Penh'],
        ];

        return collect($rows)->map(fn (array $row): int => $service->create(
            array_combine(['name', 'phone', 'email', 'address'], $row),
        )->id)->all();
    }

    /**
     * @param  array<string, int>  $suppliers
     * @return array<int, array{id: int, supplier_id: int, cost: float, price: float, opening: int, reorder: int}>
     */
    private function products(array $suppliers): array
    {
        $service = app(ProductService::class);
        $rows = [
            ['LAP-001', 'Laptop 14" Core i5 16GB', 'pcs', 520, 640, 36, 6, 'computers'],
            ['LAP-002', 'Laptop 15" Core i7 16GB', 'pcs', 760, 920, 28, 4, 'computers'],
            ['MON-001', 'Monitor 24" IPS', 'pcs', 98, 135, 40, 10, 'computers'],
            ['KEY-001', 'Wireless keyboard and mouse set', 'pcs', 14, 22, 90, 20, 'computers'],
            ['SSD-001', 'SSD 1TB SATA', 'pcs', 55, 78, 50, 12, 'computers'],
            ['UPS-001', 'UPS 1200VA', 'pcs', 68, 95, 40, 8, 'computers'],
            ['RTR-001', 'Dual-band Wi-Fi router', 'pcs', 32, 48, 45, 10, 'network'],
            ['SWT-001', '24-port gigabit switch', 'pcs', 85, 120, 40, 5, 'network'],
            ['CAB-001', 'Cat6 network cable 305m', 'box', 62, 89, 40, 6, 'network'],
            ['CAM-001', 'IP security camera 4MP', 'pcs', 36, 55, 60, 15, 'network'],
            ['PRN-001', 'Laser printer A4', 'pcs', 135, 179, 40, 5, 'office'],
            ['TNR-001', 'Laser toner cartridge', 'pcs', 28, 42, 60, 15, 'office'],
            ['PPR-001', 'Copy paper A4 80gsm (5 reams)', 'box', 16, 21, 120, 30, 'office'],
            ['CHR-001', 'Office chair, mesh back', 'pcs', 45, 69, 45, 8, 'office'],
            ['DSK-001', 'Office desk 120cm', 'pcs', 58, 89, 40, 5, 'office'],
        ];

        return array_map(function (array $row) use ($service, $suppliers): array {
            [$sku, $name, $unit, $cost, $price, $opening, $reorder, $supplier] = $row;

            $product = $service->create([
                'sku' => $sku, 'name' => $name, 'unit' => $unit, 'cost_price' => $cost, 'sale_price' => $price,
                'reorder_level' => $reorder, 'opening_stock' => $opening,
            ]);

            return [
                'id' => $product->id, 'supplier_id' => $suppliers[$supplier], 'cost' => $cost, 'price' => $price,
                'opening' => $opening, 'reorder' => $reorder,
            ];
        }, $rows);
    }

    /**
     * @return array<int, int> customer ids
     */
    private function customers(): array
    {
        $service = app(CustomerService::class);
        $rows = [
            ['Sunrise International School', 'Street 360, Boeung Keng Kang, Phnom Penh'],
            ['Riverside Boutique Hotel', 'Sisowath Quay, Daun Penh, Phnom Penh'],
            ['Golden Lotus Clinic', 'Street 63, Chamkar Mon, Phnom Penh'],
            ['Battambang Rice Trading', 'Street 1, Svay Por, Battambang'],
            ['Siem Reap Travel House', 'Sivatha Road, Siem Reap'],
            ['Kampot Pepper Cooperative', 'Riverside Road, Kampot'],
            ['Bayon Construction Group', 'Russian Boulevard, Sen Sok, Phnom Penh'],
            ['Sihanoukville Port Logistics', 'Ekareach Street, Sihanoukville'],
            ['Lotus Microfinance', 'Monivong Boulevard, Daun Penh, Phnom Penh'],
            ['Green Leaf Cafe', 'Street 240, Daun Penh, Phnom Penh'],
        ];

        return array_map(fn (array $row, int $index): int => $service->create([
            'name' => $row[0],
            'phone' => sprintf('012 000 %03d', 101 + $index),
            'email' => 'accounts@'.str($row[0])->slug('').'.example.com',
            'address' => $row[1],
        ])->id, $rows, array_keys($rows));
    }

    /**
     * @return array<int, int> employee ids
     */
    private function employees(): array
    {
        $service = app(EmployeeService::class);
        $rows = [
            ['Sok Dara', 'Operations Manager', 'Management', 950, '2022-03-01'],
            ['Chan Sreyneang', 'Accountant', 'Finance', 620, '2023-01-16'],
            ['Kim Vanna', 'Sales Executive', 'Sales', 420, '2023-06-05'],
            ['Ly Sophea', 'Sales Executive', 'Sales', 400, '2024-02-12'],
            ['Heng Rithy', 'Network Technician', 'Technical', 480, '2024-05-20'],
            ['Mao Pisey', 'HR Officer', 'HR', 450, '2024-09-02'],
            ['Nhem Bunthoeun', 'Warehouse Supervisor', 'Warehouse', 380, '2023-11-06'],
            ['Pich Sokha', 'Delivery Driver', 'Warehouse', 280, '2025-04-01'],
        ];

        return array_map(fn (array $row, int $index): int => $service->create([
            'name' => $row[0], 'position' => $row[1], 'department' => $row[2], 'salary' => $row[3], 'hired_at' => $row[4],
            'phone' => sprintf('012 000 %03d', 301 + $index), 'status' => 'active',
        ])->id, $rows, array_keys($rows));
    }

    /**
     * One purchase order per supplier, for whatever has run down.
     *
     * @param  array<int, array{id: int, supplier_id: int, cost: float, price: float, opening: int, reorder: int}>  $products
     */
    private function restock(CarbonImmutable $day, array $products, bool $receive): void
    {
        $service = app(PurchaseOrderService::class);
        $stock = Product::pluck('stock_qty', 'id');

        $short = collect($products)
            ->filter(fn (array $product): bool => $stock[$product['id']] < $product['opening'] * 0.8)
            ->groupBy('supplier_id');

        foreach ($short as $supplierId => $lines) {
            $this->travelTo($day->setTime(9, 0));

            $order = $service->create([
                'supplier_id' => $supplierId,
                'items' => $lines->map(fn (array $product): array => [
                    'product_id' => $product['id'],
                    'qty' => $product['opening'] - $stock[$product['id']],
                    'price' => $product['cost'],
                ])->values()->all(),
            ]);

            if ($receive) {
                $this->travelTo($day->addDays(2)->setTime(14, 0));
                $service->receive($order->uuid);
            }
        }
    }

    private function expenses(CarbonImmutable $month): void
    {
        $service = app(TransactionService::class);
        $rows = [
            [1, 'Rent', 700, 'Shop and warehouse rent'],
            [9, 'Utilities', mt_rand(140, 220), 'Electricity and water'],
            [9, 'Internet', 65, 'Internet and phone'],
            [15, 'Transport', mt_rand(90, 180), 'Fuel for deliveries'],
        ];

        foreach ($rows as [$day, $category, $amount, $description]) {
            $date = $month->addDays($day - 1)->setTime(11, 0);
            $this->travelTo($date);
            $service->create([
                'date' => $date->toDateString(), 'type' => 'expense', 'category' => $category,
                'amount' => $amount, 'description' => $description,
            ]);
        }
    }

    /**
     * Confirmed orders, each delivered and then paid if enough time has passed.
     *
     * @param  array<int, int>  $customers
     * @param  array<int, array{id: int, supplier_id: int, cost: float, price: float, opening: int, reorder: int}>  $products
     */
    private function sales(CarbonImmutable $month, array $customers, array $products, int $from, int $to): void
    {
        $orders = app(SalesOrderService::class);
        $shipments = app(ShipmentService::class);
        $invoices = app(InvoiceService::class);

        foreach ([5, 6, 7, 8, 9, 10, 11, 12, 13, 18, 19, 20, 21, 22, 23, 24, 26, 28] as $day) {
            if ($day < $from || $day > $to) {
                continue;
            }

            $date = $month->addDays($day - 1)->setTime(10, 0);
            $this->travelTo($date);

            $items = $this->basket($products);
            if ($items === []) {
                continue;
            }

            $order = $orders->create(['customer_id' => $customers[mt_rand(0, count($customers) - 1)], 'items' => $items]);
            $order = $orders->confirm($order->uuid);
            $shipment = Shipment::where('sales_order_id', $order->id)->firstOrFail();

            if ($date->addDay()->lte($this->today)) {
                $this->travelTo($date->addDay());
                $shipments->ship($shipment->uuid);
            }
            if ($date->addDays(3)->lte($this->today)) {
                $this->travelTo($date->addDays(3));
                $shipments->deliver($shipment->uuid);
            }
            if ($date->addDays(14)->lte($this->today)) {
                $this->travelTo($date->addDays(14));
                $invoices->pay(Invoice::where('sales_order_id', $order->id)->firstOrFail()->uuid);
            }
        }
    }

    /**
     * Two to four products that are in stock.
     *
     * @param  array<int, array{id: int, supplier_id: int, cost: float, price: float, opening: int, reorder: int}>  $products
     * @return array<int, array{product_id: int, qty: int, price: float}>
     */
    private function basket(array $products): array
    {
        $stock = Product::pluck('stock_qty', 'id');
        $items = [];

        foreach (range(1, mt_rand(2, 4)) as $line) {
            $product = $products[mt_rand(0, count($products) - 1)];
            $qty = min($stock[$product['id']], $product['price'] > 400 ? mt_rand(1, 3) : mt_rand(2, 8));

            if ($qty > 0) {
                $items[$product['id']] = ['product_id' => $product['id'], 'qty' => $qty, 'price' => $product['price']];
            }
        }

        return array_values($items);
    }

    /**
     * @param  array<int, int>  $employees
     */
    private function payroll(CarbonImmutable $month, array $employees, bool $pay): void
    {
        $service = app(PayrollService::class);
        $this->travelTo($month->endOfMonth()->setTime(16, 0));

        foreach ($employees as $employeeId) {
            $payroll = $service->create([
                'employee_id' => $employeeId,
                'period' => $month->format('Y-m'),
                'bonus' => mt_rand(0, 3) === 0 ? 50 : 0,
                'status' => 'pending',
            ]);

            if ($pay) {
                $service->pay($payroll->uuid);
            }
        }
    }

    /**
     * Work still waiting today: orders to ship, drafts and one cancelled order.
     *
     * @param  array<int, int>  $customers
     * @param  array<int, array{id: int, supplier_id: int, cost: float, price: float, opening: int, reorder: int}>  $products
     */
    private function openOrders(array $customers, array $products): void
    {
        $orders = app(SalesOrderService::class);
        $this->travelTo($this->today);

        foreach (range(1, 6) as $number) {
            $items = $this->basket($products);
            if ($items === []) {
                continue;
            }

            $order = $orders->create(['customer_id' => $customers[$number - 1], 'items' => $items]);

            if ($number <= 3) {
                $orders->confirm($order->uuid);
            }
            if ($number === 1) {
                app(ShipmentService::class)->ship(Shipment::where('sales_order_id', $order->id)->firstOrFail()->uuid);
            }
            if ($number === 6) {
                $orders->cancel($order->uuid);
            }
        }
    }
}
