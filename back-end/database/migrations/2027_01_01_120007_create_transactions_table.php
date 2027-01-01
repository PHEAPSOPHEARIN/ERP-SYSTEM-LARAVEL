<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->date('date');
            $t->string('type', 10); // income | expense
            $t->string('category', 100);
            $t->decimal('amount', 14, 2);
            $t->string('description')->nullable();
            $t->string('source', 50)->nullable(); // set when the system created it
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
