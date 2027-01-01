<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('user');
            $t->boolean('is_active')->default(true);
        });

        // Inventory
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('sku', 50)->unique();
            $t->string('name');
            $t->string('unit', 30)->default('pcs');
            $t->decimal('cost_price', 14, 2)->default(0);
            $t->decimal('sale_price', 14, 2)->default(0);
            $t->integer('stock_qty')->default(0);
            $t->integer('reorder_level')->default(0);
            $t->timestamps();
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->integer('qty'); // positive = in, negative = out
            $t->string('reference')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        // Sales & CRM
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 50)->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->timestamps();
        });
        Schema::create('sales_orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->nullable()->unique();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->default('draft'); // draft | confirmed | cancelled
            $t->decimal('total', 14, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('sales_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->integer('qty');
            $t->decimal('price', 14, 2);
        });

        // Finance & Accounting
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->nullable()->unique();
            $t->foreignId('sales_order_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->decimal('amount', 14, 2);
            $t->string('status', 20)->default('unpaid'); // unpaid | paid
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
        Schema::create('transactions', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->string('type', 10); // income | expense
            $t->string('category', 100);
            $t->decimal('amount', 14, 2);
            $t->string('description')->nullable();
            $t->string('source', 50)->nullable(); // set when the system created it
            $t->timestamps();
        });

        // HR & Payroll
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('position', 100)->nullable();
            $t->string('department', 100)->nullable();
            $t->string('phone', 50)->nullable();
            $t->decimal('salary', 14, 2)->default(0);
            $t->date('hired_at')->nullable();
            $t->string('status', 20)->default('active'); // active | inactive
            $t->timestamps();
        });
        Schema::create('payrolls', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->restrictOnDelete();
            $t->string('period', 7); // YYYY-MM
            $t->decimal('basic', 14, 2);
            $t->decimal('bonus', 14, 2)->default(0);
            $t->decimal('deduction', 14, 2)->default(0);
            $t->decimal('net', 14, 2);
            $t->string('status', 20)->default('pending'); // pending | paid
            $t->timestamps();
            $t->unique(['employee_id', 'period']);
        });

        // Supply Chain
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 50)->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->timestamps();
        });
        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->nullable()->unique();
            $t->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->default('ordered'); // ordered | received | cancelled
            $t->decimal('total', 14, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('purchase_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->integer('qty');
            $t->decimal('price', 14, 2);
        });
        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_order_id')->unique()->constrained()->restrictOnDelete();
            $t->string('address')->nullable();
            $t->string('status', 20)->default('pending'); // pending | shipped | delivered
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['shipments', 'purchase_order_items', 'purchase_orders', 'suppliers', 'payrolls', 'employees',
            'transactions', 'invoices', 'sales_order_items', 'sales_orders', 'customers', 'stock_movements', 'products'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'is_active']));
    }
};
