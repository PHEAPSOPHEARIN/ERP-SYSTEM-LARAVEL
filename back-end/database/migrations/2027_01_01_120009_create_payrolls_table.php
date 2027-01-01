<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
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
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
