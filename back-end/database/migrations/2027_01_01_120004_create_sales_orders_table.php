<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_orders', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('number', 30)->nullable()->unique();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->default('draft'); // draft | confirmed | cancelled
            $t->decimal('total', 14, 2)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_orders');
    }
};
