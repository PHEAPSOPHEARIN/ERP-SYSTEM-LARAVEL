<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('sku', 50)->unique();
            $t->string('name');
            $t->string('unit', 30)->default('pcs');
            $t->decimal('cost_price', 14, 2)->default(0);
            $t->decimal('sale_price', 14, 2)->default(0);
            $t->integer('stock_qty')->default(0);
            $t->integer('reorder_level')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
